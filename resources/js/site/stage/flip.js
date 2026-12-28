// 포인터가 지나간 칸을 켰다가 되돌리는 격자. 칸마다의 켜진 정도(0~1)를 텍스처 한 장에 담음
const REACH = 76;
const TURN = 0.32;

/** 칸마다 정해진 난수 (0~1) */
const noise = (x, y) => Math.abs(Math.sin(x * 127.1 + y * 311.7) * 43758.5453) % 1;

/** 점에서 선분까지의 거리 */
function distance(x, y, a, b) {
    const [dx, dy] = [b.x - a.x, b.y - a.y];
    const t = Math.min(1, Math.max(0, ((x - a.x) * dx + (y - a.y) * dy) / (dx * dx + dy * dy || 1)));

    return Math.hypot(x - a.x - dx * t, y - a.y - dy * t);
}

/** @param {WebGL2RenderingContext} gl @param {number} cell 칸 크기 (px) */
export function createFlipGrid(gl, cell) {
    const texture = gl.createTexture();
    let [cols, rows] = [0, 0];
    let amount;
    let hold;
    let pixels;
    let before = null;
    let clock = 0;
    let busy = false;

    const upload = () => {
        gl.activeTexture(gl.TEXTURE2);
        gl.bindTexture(gl.TEXTURE_2D, texture);
        gl.pixelStorei(gl.UNPACK_ALIGNMENT, 1);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.R8, cols, rows, 0, gl.RED, gl.UNSIGNED_BYTE, pixels);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.NEAREST);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.NEAREST);
    };

    /** 지나간 길 둘레의 칸에 켜져 있을 시간을 줌. 바깥으로 갈수록 드문드문 */
    const touch = (from, to) => {
        const [left, right] = [Math.min(from.x, to.x), Math.max(from.x, to.x)].map((x) => x / cell);
        const [top, bottom] = [Math.min(from.y, to.y), Math.max(from.y, to.y)].map((y) => y / cell);
        const pad = REACH / cell;
        for (let y = Math.max(0, Math.floor(top - pad)); y <= Math.min(rows - 1, bottom + pad); y++) {
            for (let x = Math.max(0, Math.floor(left - pad)); x <= Math.min(cols - 1, right + pad); x++) {
                const seed = noise(x, y);
                if (distance((x + 0.5) * cell, (y + 0.5) * cell, from, to) < REACH * (0.62 + seed * 0.38)) {
                    hold[y * cols + x] = 0.2 + noise(y, x) * 0.14;
                    busy = true;
                }
            }
        }
    };

    return {
        texture,
        update(pointer, width, height, time) {
            const [nextCols, nextRows] = [Math.ceil(width / cell), Math.ceil(height / cell)];
            if (nextCols !== cols || nextRows !== rows) {
                [cols, rows] = [nextCols, nextRows];
                amount = new Float32Array(cols * rows);
                hold = new Float32Array(cols * rows);
                pixels = new Uint8Array(cols * rows);
                upload();
            }
            const delta = Math.min(0.05, Math.max(0, time - clock));
            clock = time;

            if (pointer.x > -9000 && pointer.power > 0.05) {
                const now = { x: pointer.x, y: pointer.y };
                // 가만히 있으면 새로 켜지 않아 사진이 그대로 돌아옴
                if (before && Math.hypot(now.x - before.x, now.y - before.y) > 0.8) {
                    touch(before, now);
                }
                before = now;
            } else {
                before = null;
            }
            if (!busy) {
                return;
            }
            busy = false;
            for (let i = 0; i < amount.length; i++) {
                if (hold[i] <= 0 && amount[i] <= 0) {
                    continue;
                }
                hold[i] -= delta;
                amount[i] = Math.min(1, Math.max(0, amount[i] + (hold[i] > 0 ? delta : -delta) / TURN));
                const t = amount[i];
                pixels[i] = Math.round(t * t * (3 - 2 * t) * 255);
                busy = true;
            }
            upload();
        },
    };
}
