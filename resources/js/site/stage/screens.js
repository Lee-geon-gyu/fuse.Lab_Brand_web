// 상세의 화면 캡처 연출: 창 뒤로 흐르는 화면 벽 · 창 안을 덮은 픽셀 걷기 (WebGL2 로 한 번에 그림)
import { createProgram, createSurface, PURPLE, QUAD_VERT } from './gl';

const PIECE = { width: 560, height: 350 };
const ROWS = 4;
const COLUMNS = 8;

const WALL_VERT = `#version 300 es
uniform vec2 uSize;
uniform float uTurn, uEnter, uCount;
out vec2 vUv;
out float vAlpha;
flat out float vLayer;
void main(){
    int row = gl_InstanceID / ${COLUMNS}, column = gl_InstanceID % ${COLUMNS};
    float r = float(row), size = max(uSize.x, 900.);
    float way = row % 2 == 1 ? -1. : 1.;
    // 안으로 굽은 벽: 가운데가 멀고 양옆이 가까움. 줄마다 반대로 흐름
    float angle = radians((fract(float(column) / ${COLUMNS}. + r * .04 + way * uTurn) - .5) * 160.);
    vec2 corner = vec2(gl_VertexID & 1, gl_VertexID >> 1);
    vec2 at = (corner - .5) * vec2(.235, .147) * size;
    float x = at.x * cos(angle) + sin(angle) * size * .75;
    float z = at.x * sin(angle) + size * (.35 - .75 * cos(angle));
    float y = at.y + (r - ${(ROWS - 1) / 2}) * size * .165 + (1. - uEnter) * size * .12 * (r + 1.) + uSize.y * .04;
    vec2 tilt = vec2(x * .9962 + y * .0872, y * .9962 - x * .0872);
    gl_Position = vec4(tilt / uSize * vec2(2., -2.), 0., 1. - z / (size * .7));
    float side = min(1., abs(degrees(angle)) / 45.);
    vUv = corner;
    vAlpha = uEnter * (.16 + .42 * side * side);
    vLayer = mod(float(gl_InstanceID * 3 + row), uCount);
}`;

const WALL_FRAG = `#version 300 es
precision highp float;
precision highp sampler2DArray;
uniform sampler2DArray uPieces;
uniform float uHeight;
in vec2 vUv;
in float vAlpha;
flat in float vLayer;
out vec4 frag;
void main(){
    vec2 box = vec2(${PIECE.width}., ${PIECE.height}.) * .5;
    vec2 q = abs(vUv * box * 2. - box) - box + 13.;
    float edge = length(max(q, 0.)) + min(max(q.x, q.y), 0.) - 13.;
    float down = 1. - gl_FragCoord.y / uHeight;
    float alpha = vAlpha * clamp(-edge / fwidth(edge), 0., 1.) * smoothstep(.04, .34, down) * smoothstep(.97, .74, down);
    frag = vec4(texture(uPieces, vec3(vUv, vLayer)).rgb * alpha, alpha);
}`;

const VEIL_FRAG = `#version 300 es
precision highp float;
uniform vec2 uSize;
uniform float uRatio, uProgress;
uniform vec3 uAccent;
out vec4 frag;
float hash(vec2 p){ return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }
void main(){
    vec2 px = vec2(gl_FragCoord.x, uSize.y * uRatio - gl_FragCoord.y) / uRatio;
    vec2 cell = floor(px / 14.), mid = (cell + .5) * 14.;
    float delay = length(uSize - mid) / length(uSize) * .55 + hash(cell) * .13;
    // 0 → 1 은 검정 위에 보라가 차고, 1 → 2 는 보라가 줄며 뒤가 드러남
    float phase = clamp((uProgress - delay) / .32 * 2., 0., 2.);
    vec2 local = abs(px - mid) / 14.;
    float ink = step(max(local.x, local.y), (1. - abs(phase - 1.)) * .5) * step(.001, phase) * step(phase, 1.999);
    frag = vec4(uAccent * ink, max(ink, step(phase, .999)));
}`;

const nextFrame = () => new Promise((resolve) => requestAnimationFrame(resolve));

/** 긴 화면 캡처를 한 화면씩 자름. 풀기·줄이기는 브라우저가 백그라운드에서 함 */
async function cutPieces(url) {
    const image = new Image();
    image.src = url;
    await new Promise((resolve, reject) => Object.assign(image, { onload: resolve, onerror: reject }));
    const cut = Math.min(image.naturalHeight, (image.naturalWidth * PIECE.height) / PIECE.width);
    const scale = PIECE.height / cut;
    const [width, height] = [Math.round(image.naturalWidth * scale), Math.round(image.naturalHeight * scale)];
    const blob = await (await fetch(url)).blob();
    const sheet = await createImageBitmap(blob, { resizeWidth: width, resizeHeight: height, resizeQuality: 'medium' });
    const count = Math.min(10, Math.max(1, Math.floor(height / PIECE.height)));
    const pieces = await Promise.all(Array.from({ length: count }, (_, i) => {
        const top = count > 1 ? Math.round(((height - PIECE.height) * i) / (count - 1)) : 0;

        return createImageBitmap(sheet, Math.round((width - PIECE.width) / 2), top, PIECE.width, PIECE.height);
    }));
    sheet.close();

    return pieces;
}

/**
 * 창 뒤: 이 프로젝트의 화면들이 안으로 굽은 벽을 따라 줄마다 엇갈려 흘러감
 * @param {HTMLElement} host @param {string[]} urls 화면 캡처와 대표 이미지 주소
 */
export async function createWall(host, urls, { trigger, signal }) {
    const cuts = await Promise.all(urls.map((url) => cutPieces(url).catch(() => [])));
    const pieces = cuts.flat();
    if (!pieces.length || signal?.aborted) {
        return null;
    }
    const state = { turn: 0, scroll: 0, enter: 0, ready: 0 };
    let shader;
    const surface = createSurface(host, {
        trigger,
        limit: 1.25,
        setup({ gl }) {
            shader = createProgram(gl, WALL_VERT, WALL_FRAG);
            gl.bindTexture(gl.TEXTURE_2D_ARRAY, gl.createTexture());
            gl.texStorage3D(gl.TEXTURE_2D_ARRAY, 5, gl.RGBA8, PIECE.width, PIECE.height, pieces.length);
            gl.texParameteri(gl.TEXTURE_2D_ARRAY, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
            gl.texParameteri(gl.TEXTURE_2D_ARRAY, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
            gl.texParameteri(gl.TEXTURE_2D_ARRAY, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
            gl.enable(gl.BLEND);
            gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
        },
        onDraw({ gl, canvas, width, height }) {
            const enter = state.enter * state.ready;
            if (enter <= 0) {
                return;
            }
            shader.use();
            shader.f('uSize', width, height);
            shader.f('uHeight', canvas.height);
            shader.f('uTurn', state.turn + state.scroll * 0.35);
            shader.f('uEnter', enter);
            shader.f('uCount', pieces.length);
            gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, ROWS * COLUMNS);
        },
    });
    if (!surface) {
        return null;
    }
    // 한 프레임에 한 장씩 올려 스크롤이 끊기지 않게 함
    const { gl } = surface;
    for (let i = 0; i < pieces.length; i++) {
        await nextFrame();
        if (!surface.alive || signal?.aborted) {
            surface.destroy();

            return null;
        }
        gl.texSubImage3D(gl.TEXTURE_2D_ARRAY, 0, 0, 0, i, PIECE.width, PIECE.height, 1, gl.RGBA, gl.UNSIGNED_BYTE, pieces[i]);
        pieces[i].close();
    }
    gl.generateMipmap(gl.TEXTURE_2D_ARRAY);

    return { state, destroy: surface.destroy };
}

/** 창 안을 덮은 검은 화면이 오른쪽 아래부터 보라 픽셀로 걷힘. progress 0(가림) ~ 1(다 걷힘) */
export function createVeil(host, trigger) {
    const state = { progress: 0 };
    let shader;
    const surface = createSurface(host, {
        className: 'pixel-reveal',
        trigger,
        limit: 1,
        setup({ gl }) {
            shader = createProgram(gl, QUAD_VERT, VEIL_FRAG);
        },
        onDraw({ gl, width, height, ratio }) {
            shader.use();
            shader.f('uSize', width, height);
            shader.f('uRatio', ratio);
            shader.f('uProgress', state.progress);
            shader.f('uAccent', ...PURPLE);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        },
    });

    return surface && { state, destroy: surface.destroy };
}
