// 디더 장막: 마침표에서 자라난 사각형이 화면을 덮고, 다시 픽셀로 흩어지며 다음 장면(검정)을 드러냄
import { BAYER, createProgram, createSurface, PURPLE, QUAD_VERT } from './gl';

const FRAG = `#version 300 es
precision highp float;
uniform vec2 uRes, uCenter;
uniform float uRatio, uSize, uMelt, uClear, uCell, uAngle;
uniform vec3 uColor;
out vec4 frag;
${BAYER}
void main(){
    vec2 px = vec2(gl_FragCoord.x, uRes.y - gl_FragCoord.y) / uRatio;
    vec2 cell = floor(px / uCell);
    vec2 mid = (cell + .5) * uCell;
    float threshold = bayer8(cell) * .98 + .01;
    vec2 d = mid - uCenter;
    float c = cos(uAngle), s = sin(uAngle);
    d = mat2(c, -s, s, c) * d;
    float edge = max(abs(d.x), abs(d.y));
    float soft = clamp(uSize * .35, 1., 260.);
    float solid = step(max(abs(px.x - uCenter.x), abs(px.y - uCenter.y)), uSize) * step(uSize, 24.);
    float fill = max(solid, step(threshold, clamp((uSize - edge) / soft + .5, 0., 1.)) * step(24., uSize));
    float far = length(uRes / uRatio);
    float ring = length(mid - uCenter) / far;
    float melt = step(threshold, clamp(uMelt * 1.9 - ring * .9, 0., 1.));
    float clear = step(threshold, clamp(uClear * 1.9 - (1. - ring) * .9, 0., 1.));
    vec3 color = mix(uColor, vec3(0.), melt);
    float alpha = fill * (1. - clear);
    frag = vec4(color * alpha, alpha);
}`;

/** state: size(사각형 반폭 px) · melt(보라→검정 0~1) · clear(장막 걷힘 0~1) · x·y(중심) */
export function createVeil(host, { className = 'stage-canvas--veil', color = PURPLE, cell = 10, state: initial, trigger } = {}) {
    const state = { size: 0, melt: 0, clear: 0, x: 0, y: 0, angle: 0, ...initial };
    let shader;
    const surface = createSurface(host, {
        className,
        trigger,
        setup({ gl }) {
            shader = createProgram(gl, QUAD_VERT, FRAG);
        },
        onDraw({ gl, canvas, ratio }) {
            if (state.size <= 0 || state.clear >= 1) {
                return;
            }
            shader.use();
            shader.f('uRes', canvas.width, canvas.height);
            shader.f('uRatio', ratio);
            shader.f('uCenter', state.x, state.y);
            shader.f('uSize', state.size);
            shader.f('uMelt', state.melt);
            shader.f('uClear', state.clear);
            shader.f('uCell', cell);
            shader.f('uAngle', state.angle);
            shader.f('uColor', ...color);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        },
    });

    return surface && { state, surface, destroy: surface.destroy };
}
