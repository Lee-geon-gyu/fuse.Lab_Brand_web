// 네모 픽셀로 채우고 드러내는 효과 (Canvas 2D)
// 카드 호버: 포인터가 들어온 자리에서 네모 픽셀이 번져 카드를 채우고, 나간 자리로 빨려 들어가며 비워짐
import { gsap } from './scene';

const CELL = 10;
const SOFT = 90; // 번지는 가장자리의 폭 (px)
const COLOR = '#5b18f1';

const noise = (x, y) => Math.abs(Math.sin(x * 127.1 + y * 311.7) * 43758.5453) % 1;

/** 포인터가 카드 테두리를 넘은 지점 (카드 왼쪽 위 기준). 빨리 움직이면 이벤트가 이미 안쪽·바깥쪽 깊은 곳에서 오므로 되짚어 구함 */
function crossing(card, event, last) {
    const { left, top, width, height } = card.getBoundingClientRect();
    const inside = (p) => p.x >= 0 && p.y >= 0 && p.x <= width && p.y <= height;
    let a = { x: event.clientX - left, y: event.clientY - top };
    let b = last ? { x: last.x - left, y: last.y - top } : a;
    if (inside(a) !== inside(b)) {
        const start = inside(a);
        for (let i = 0; i < 12; i++) {
            const middle = { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 };
            inside(middle) === start ? (a = middle) : (b = middle);
        }
    }

    return { x: Math.min(width, Math.max(0, a.x)), y: Math.min(height, Math.max(0, a.y)) };
}

/** @param {HTMLElement} card @returns {() => void} 정리 함수 */
export function pixelFill(card) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return () => {};
    }
    canvas.className = 'pixel-fill';
    canvas.setAttribute('aria-hidden', 'true');
    card.prepend(canvas);
    // 들어왔다 나간 한 번이 물결 하나. 비워지는 중에 다시 들어오면 새 물결이 겹쳐 참
    const waves = new Set();
    let current = null;
    let last = null;
    const track = (event) => (last = { x: event.clientX, y: event.clientY });

    const amount = ({ x, y, reach }, px, py, seed) => Math.min(1, Math.max(0, (reach - Math.hypot(px - x, py - y)) / SOFT - seed * 0.8));
    const draw = () => {
        const [width, height] = [card.clientWidth, card.clientHeight];
        const ratio = Math.min(2, window.devicePixelRatio || 1);
        const [w, h] = [Math.round(width * ratio), Math.round(height * ratio)];
        if (canvas.width !== w || canvas.height !== h) {
            [canvas.width, canvas.height] = [w, h];
        }
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);
        ctx.fillStyle = COLOR;
        for (let y = 0; y * CELL < height; y++) {
            for (let x = 0; x * CELL < width; x++) {
                const [px, py, seed] = [(x + 0.5) * CELL, (y + 0.5) * CELL, noise(x, y)];
                let most = 0;
                for (const { fill, drain } of waves) {
                    most = Math.max(most, Math.min(amount(fill, px, py, seed), drain ? amount(drain, px, py, seed) : 1));
                }
                const size = Math.round(most * CELL);
                if (size > 0) {
                    const inset = (CELL - size) / 2;
                    ctx.fillRect(x * CELL + inset, y * CELL + inset, size, size);
                }
            }
        }
    };
    // 가장 먼 모서리의 칸까지 다 차는 거리
    const full = ({ x, y }) => Math.hypot(Math.max(x, card.clientWidth - x), Math.max(y, card.clientHeight - y)) + SOFT * 1.8;

    const enter = (event) => {
        const fill = { ...crossing(card, event, last), reach: 0 };
        current = { fill, drain: null };
        waves.add(current);
        gsap.to(fill, { reach: full(fill), duration: 0.75, ease: 'power2.out', onUpdate: draw });
    };
    const leave = (event) => {
        const wave = current;
        if (!wave) {
            return;
        }
        current = null;
        const at = crossing(card, event, last);
        wave.drain = { ...at, reach: full(at) };
        gsap.to(wave.drain, {
            reach: 0,
            duration: 0.7,
            ease: 'power2.inOut',
            onUpdate: draw,
            onComplete: () => {
                gsap.killTweensOf(wave.fill);
                waves.delete(wave);
                draw();
            },
        });
    };
    window.addEventListener('pointermove', track, { passive: true });
    card.addEventListener('pointerenter', enter);
    card.addEventListener('pointerleave', leave);

    return () => {
        window.removeEventListener('pointermove', track);
        card.removeEventListener('pointerenter', enter);
        card.removeEventListener('pointerleave', leave);
        waves.forEach(({ fill, drain }) => gsap.killTweensOf([fill, drain].filter(Boolean)));
        canvas.remove();
    };
}

/** phase 0 → 1 은 검정 위에 보라가 차고, 1 → 2 는 보라가 줄며 뒤가 드러남 */
function paintCell(ctx, x, y, size, phase) {
    if (phase < 1) {
        ctx.fillStyle = '#000';
        ctx.fillRect(x, y, size, size);
    }
    const side = Math.round((phase < 1 ? phase : 2 - phase) * size);
    if (side > 0) {
        ctx.fillStyle = COLOR;
        ctx.fillRect(x + (size - side) / 2, y + (size - side) / 2, side, side);
    }
}

/**
 * 검은 화면 열기: 사각형 하나에서 같은 크기의 픽셀이 사방으로 번지고, 지나간 자리에 뒤 화면이 드러남
 * @param {HTMLElement} host 화면을 덮은 상자 @param {DOMRect} seed 시작 사각형 (한 칸의 크기와 자리가 됨)
 */
export function pixelOpen(host, seed) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const state = { progress: 0 };
    const [width, height] = [host.clientWidth, host.clientHeight];
    const ratio = Math.min(2, window.devicePixelRatio || 1);
    const size = Math.round(seed.width);
    const [left, top] = [Math.round(seed.left), Math.round(seed.top)];
    const far = Math.hypot(Math.max(left, width - left), Math.max(top, height - top)) / size;
    const band = 0.2;
    canvas.className = 'pixel-reveal';
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    host.append(canvas);

    const cells = [];
    for (let y = -Math.ceil(top / size); top + y * size < height; y++) {
        for (let x = -Math.ceil(left / size); left + x * size < width; x++) {
            cells.push({ x: left + x * size, y: top + y * size, seed: !x && !y, delay: Math.hypot(x, y) / far + noise(x + 200, y + 200) * 0.12 });
        }
    }
    const draw = () => {
        const reach = state.progress * (1.12 + band * 2);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);
        for (const cell of cells) {
            const phase = Math.min(2, Math.max(cell.seed ? 1 : 0, (reach - cell.delay) / band));
            if (phase < 2) {
                paintCell(ctx, cell.x, cell.y, size, phase);
            }
        }
    };
    draw();

    return { state, draw, destroy: () => canvas.remove() };
}

/**
 * 사진 등장: 아래 모서리에서 보라 픽셀이 번져 지나간 자리에 사진이 드러남
 * @param {HTMLElement} media 사진 상자 @param {boolean} fromRight 오른쪽 아래에서 시작할지
 * @returns {{ state: { progress: number }, draw: () => void, destroy: () => void }} progress 0(안 보임) ~ 1(사진만)
 */
export function pixelReveal(media, fromRight) {
    const size = 14;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const state = { progress: 0 };
    canvas.className = 'pixel-reveal';
    canvas.setAttribute('aria-hidden', 'true');
    media.append(canvas);

    const draw = () => {
        const [width, height] = [media.clientWidth, media.clientHeight];
        const ratio = Math.min(2, window.devicePixelRatio || 1);
        const [w, h] = [Math.round(width * ratio), Math.round(height * ratio)];
        if (canvas.width !== w || canvas.height !== h) {
            [canvas.width, canvas.height] = [w, h];
        }
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);
        const far = Math.hypot(width, height);
        for (let y = 0; y * size < height; y++) {
            for (let x = 0; x * size < width; x++) {
                const [px, py] = [(x + 0.5) * size, (y + 0.5) * size];
                const delay = (Math.hypot(fromRight ? width - px : px, height - py) / far) * 0.55 + noise(x, y) * 0.13;
                const phase = Math.min(2, Math.max(0, ((state.progress - delay) / 0.32) * 2));
                paintCell(ctx, x * size, y * size, size, phase);
            }
        }
    };

    return { state, draw, destroy: () => canvas.remove() };
}

/**
 * 사진 바꾸기: 왼쪽에서 보라 픽셀이 차올라 지금 사진을 덮고, 줄어들며 다음 사진이 드러남
 * @param {HTMLElement} media 사진 상자 @param {HTMLImageElement} next 디코딩이 끝난 다음 사진
 */
export function pixelSwap(media, next) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const state = { progress: 0 };
    const [width, height] = [media.clientWidth, media.clientHeight];
    const ratio = Math.min(2, window.devicePixelRatio || 1);
    const size = Math.max(4, Math.round(height / 12));
    // object-cover 와 같은 자리
    const scale = Math.max(width / next.naturalWidth, height / next.naturalHeight);
    const [left, top] = [(width - next.naturalWidth * scale) / 2, (height - next.naturalHeight * scale) / 2];
    canvas.className = 'pixel-reveal';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    media.append(canvas);

    const draw = () => {
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);
        const squares = [];
        ctx.save();
        ctx.beginPath();
        for (let y = 0; y * size < height; y++) {
            for (let x = 0; x * size < width; x++) {
                const delay = ((x * size) / width) * 0.5 + noise(x, y) * 0.16;
                const phase = Math.min(2, Math.max(0, ((state.progress - delay) / 0.34) * 2));
                if (phase >= 1) {
                    ctx.rect(x * size, y * size, size, size);
                }
                const side = Math.round((phase < 1 ? phase : 2 - phase) * size);
                if (side > 0) {
                    squares.push([x * size + (size - side) / 2, y * size + (size - side) / 2, side]);
                }
            }
        }
        ctx.clip();
        ctx.drawImage(next, left, top, next.naturalWidth * scale, next.naturalHeight * scale);
        ctx.restore();
        ctx.fillStyle = COLOR;
        squares.forEach(([x, y, side]) => ctx.fillRect(x, y, side, side));
    };

    return { state, draw, destroy: () => canvas.remove() };
}
