// 포트폴리오 배경: 사진이 망점으로 부서졌다가 다음 사진으로 다시 맺힘
import { createProgram, createSurface, PURPLE, QUAD_VERT, trackPointer } from './gl';
import { createFlipGrid } from './flip';

// 화면 전환 망점의 칸 · 포인터에 켜지는 픽셀의 칸 (px)
const CELL = 11;
const TILE = 8;

const FRAG = `#version 300 es
precision highp float;
uniform sampler2D uA, uB;
uniform vec2 uRes, uSizeA, uSizeB, uFocusA, uFocusB;
uniform float uRatio, uMix, uIntro, uZoom, uTime, uDir, uShade;
uniform vec3 uAccent;
uniform sampler2D uFlip;
in vec2 vUv;
out vec4 frag;
float hash(vec2 p){ return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }
vec2 cover(vec2 uv, vec2 size, float zoom){
    float a = (uRes.x / uRes.y) / (size.x / size.y);
    vec2 s = a > 1. ? vec2(1., 1. / a) : vec2(a, 1.);
    return (uv - .5) * s / zoom + .5;
}
vec3 photo(vec2 uv, float side){
    vec2 slide = vec2(uDir * .06, 0.);
    vec3 a = texture(uA, cover(uv + slide * uMix, uSizeA, uZoom + uMix * .12)).rgb;
    vec3 b = texture(uB, cover(uv - slide * (1. - uMix), uSizeB, uZoom + (1. - uMix) * .12)).rgb;
    return mix(a, b, side);
}
void main(){
    vec2 uv = vec2(vUv.x, 1. - vUv.y);
    vec2 px = uv * uRes / uRatio;
    float size = ${CELL}.;
    vec2 cell = floor(px / size);
    vec2 mid = (cell + .5) * size;
    vec2 cellUv = mid * uRatio / uRes;
    float along = uDir > 0. ? 1. - cellUv.x : cellUv.x;
    float n = hash(cell) * .22;
    // 끝자락에서 몇 칸이 늦게 바뀌며 튀지 않게 앞뒤로 여유를 둠
    float q = clamp(uMix * 2.02 - .06 - (along * .68 + n), 0., 1.);
    float broken = 1. - abs(2. * q - 1.);
    float side = step(.5, q);
    float up = clamp(uIntro * 1.8 - ((1. - cellUv.y) * .58 + n), 0., 1.);
    float k = max(broken, 1. - up);
    vec3 sharp = photo(uv, side);
    vec3 coarse = photo(cellUv, side);
    float luma = dot(coarse, vec3(.299, .587, .114));
    float radius = mix(.86, .12 + sqrt(luma) * .62, smoothstep(0., .45, k)) * (1. - smoothstep(.55, 1., k));
    float dist = length(px - mid) / size;
    float dotMask = clamp((radius - dist) * size * uRatio * .5 + .5, 0., 1.);
    vec3 ink = mix(coarse * 1.25, uAccent * (.5 + luma * 1.6), broken * .55);
    vec3 color = mix(sharp, ink, smoothstep(.02, .3, k)) * mix(1., dotMask, smoothstep(0., .12, k));
    color *= uShade;
    // 포인터가 지나간 칸: 0 = 사진, 1 = 흰 픽셀이 칸을 다 채움
    vec2 slot = floor(px / ${TILE}.);
    float flip = texelFetch(uFlip, ivec2(slot), 0).r;
    vec2 local = abs(px / ${TILE}. - slot - .5);
    // 가로세로가 같이 커져 언제나 정사각형. 색은 사진과 흰 면 둘뿐
    color = mix(color, vec3(.92), step(max(local.x, local.y), flip * .5) * step(.004, flip));
    frag = vec4(color, 1.);
}`;

const loadImage = (src) => new Promise((resolve, reject) => {
    const image = new Image();
    image.onload = () => resolve(image);
    image.onerror = reject;
    image.src = src;
});

/** @param {HTMLElement} host @param {string[]} urls 슬라이드 순서대로의 배경 주소 */
export async function createHalftone(host, urls, { pointerArea = host, trigger, signal, onLost, shade = 0.6 } = {}) {
    const images = await Promise.all(urls.map(loadImage)).catch(() => null);
    if (!images || signal?.aborted || !host.isConnected) {
        return null;
    }
    const state = { position: 0, intro: 1, zoom: 1, dir: 1 };
    const { pointer, destroy: untrack } = trackPointer(pointerArea, host);
    let shader;
    let textures;
    let flips;
    const surface = createSurface(host, {
        className: 'stage-canvas--story',
        trigger,
        onLost,
        setup({ gl }) {
            shader = createProgram(gl, QUAD_VERT, FRAG);
            flips = createFlipGrid(gl, TILE);
            const limit = Math.min(2048, gl.getParameter(gl.MAX_TEXTURE_SIZE));
            textures = images.map((image) => {
                const scale = Math.min(1, limit / Math.max(image.naturalWidth, image.naturalHeight));
                const sheet = document.createElement('canvas');
                sheet.width = Math.max(1, Math.round(image.naturalWidth * scale));
                sheet.height = Math.max(1, Math.round(image.naturalHeight * scale));
                sheet.getContext('2d').drawImage(image, 0, 0, sheet.width, sheet.height);
                const texture = gl.createTexture();
                gl.bindTexture(gl.TEXTURE_2D, texture);
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, sheet);
                gl.generateMipmap(gl.TEXTURE_2D);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);

                return { texture, width: sheet.width, height: sheet.height };
            });
        },
        onDraw({ gl, canvas, ratio, width, height }, time) {
            // 위치는 끝없이 이어지는 수라 사진 수로 나눈 나머지를 씀 (마지막 다음이 처음)
            const count = textures.length;
            const from = Math.floor(state.position + 0.0005);
            const pick = (index) => textures[((index % count) + count) % count];
            const [a, b] = [pick(from), pick(from + 1)];
            flips.update(pointer, width, height, time);
            shader.use();
            [a, b].forEach((item, i) => {
                gl.activeTexture(gl.TEXTURE0 + i);
                gl.bindTexture(gl.TEXTURE_2D, item.texture);
            });
            shader.i('uA', 0);
            shader.i('uB', 1);
            gl.activeTexture(gl.TEXTURE2);
            gl.bindTexture(gl.TEXTURE_2D, flips.texture);
            shader.i('uFlip', 2);
            shader.f('uRes', canvas.width, canvas.height);
            shader.f('uRatio', ratio);
            shader.f('uSizeA', a.width, a.height);
            shader.f('uSizeB', b.width, b.height);
            shader.f('uMix', Math.max(0, state.position - from));
            shader.f('uIntro', state.intro);
            shader.f('uZoom', state.zoom);
            shader.f('uDir', state.dir);
            shader.f('uTime', time);
            shader.f('uShade', shade);
            shader.f('uAccent', ...PURPLE);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        },
    });
    if (!surface) {
        untrack();

        return null;
    }

    return {
        state,
        surface,
        destroy() {
            untrack();
            surface.destroy();
        },
    };
}
