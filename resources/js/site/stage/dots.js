// 도트 디더 SVG 를 점 단위로 풀어 WebGL 로 그림. 모인 상태(gather 1)는 원본 SVG 와 같은 위치·크기
import { createProgram, createSurface, PURPLE, trackPointer } from './gl';

const STRIDE = 13;
const DEFAULTS = { gather: 1, spread: 260, morph: 0, focus: 0, shimmer: 0.12, force: 34, reach: 90, driftX: 0, driftY: 0, float: 0, rise: 0 };

/** 점 묶음의 연출 값. 캔버스가 늦게 생겨도 스크롤 연출이 먼저 이 객체를 움직일 수 있게 장면에서 만들어 넘김 */
export const dotState = (values) => ({ ...DEFAULTS, ...values });

const VERT = `#version 300 es
layout(location=0) in vec4 aHome;
layout(location=1) in vec4 aShape;
layout(location=2) in vec4 aColor;
layout(location=3) in float aGroup;
uniform vec2 uRes;
uniform float uRatio, uTime, uGather, uSpread, uMorph, uShimmer, uFocus, uForce, uReach;
uniform vec3 uPointer, uAccent;
uniform vec2 uDrift;
uniform float uEdge, uFloat, uRise;
out vec4 vColor;
out float vRadius;
float stagger(float p, float r, float s){ float t = clamp(p * (1. + s) - r * s, 0., 1.); return t * t * (3. - 2. * t); }
void main(){
    float seed = aShape.z, seed2 = aShape.w;
    float g = stagger(uGather, seed, .7);
    float m = stagger(uMorph, seed2, .6);
    vec2 pos = mix(aHome.xy, aHome.zw, m);
    float hop = sin(m * 3.14159);
    float ang = seed * 6.28318 + uTime * .25 * (seed2 - .5);
    float away = 1. - g;
    float swirl = ang + away * 2.4;
    pos += vec2(cos(swirl), sin(swirl)) * away * uSpread * (.35 + seed2);
    pos += uDrift * away * (.4 + seed);
    // 제자리에서 저마다 다른 박자로 떠다님
    pos += vec2(sin(uTime * .32 + seed * 41.), cos(uTime * .26 + seed2 * 37.)) * uFloat * (.3 + seed) * (1. - m);
    pos.y += uRise * (.1 + seed2) * (1. - m);
    pos += vec2(cos(ang * 3.), sin(ang * 2.)) * hop * 46. * seed;
    vec2 d = pos - uPointer.xy;
    float near = exp(-dot(d, d) / (uReach * uReach)) * uPointer.z;
    pos += normalize(d + .001) * near * uForce * (.5 + seed);
    float wave = sin(uTime * 1.8 + aHome.x * .012 + aHome.y * .018 + seed * 1.5);
    float radius = mix(aShape.x, aShape.y, m) * (1. + wave * uShimmer) * (1. + near * .9 + hop * .5);
    radius *= mix(.75, 1., g);
    vec4 color = aColor;
    float focus = uFocus * m;
    color.a *= mix(1., mix(.28, 1., aGroup), uFocus);
    color.rgb = mix(color.rgb, vec3(1.), focus * aGroup * .85);
    color.rgb = mix(color.rgb, uAccent, clamp(near * 1.3 + hop * .9 + away * seed * .8, 0., 1.));
    color.a *= mix(smoothstep(0., .5, g), 1., step(.999, g));
    // 흩어진 점만 캔버스 가장자리에서 서서히 사라짐 (모인 점은 시안 그대로)
    vec2 inset = min(pos, uRes - pos);
    color.a *= mix(smoothstep(0., uEdge, min(inset.x, inset.y)), 1., g);
    vColor = color;
    vRadius = radius * uRatio;
    gl_Position = vec4(pos / uRes * vec2(2., -2.) + vec2(-1., 1.), 0., 1.);
    gl_PointSize = vRadius * 2. + 2.;
}`;

const FRAG = `#version 300 es
precision mediump float;
in vec4 vColor;
in float vRadius;
out vec4 frag;
void main(){
    float d = length(gl_PointCoord - .5) * (vRadius * 2. + 2.);
    float a = clamp(vRadius - d + .5, 0., 1.) * vColor.a;
    frag = vec4(vColor.rgb * a, a);
}`;

const parsed = new Map();

function hexToRgb(value) {
    const hex = value === 'white' ? 'ffffff' : value.replace('#', '');

    return [0, 2, 4].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
}

/** 점마다 원 하나인 SVG 를 [{ x, y, r, color }] 로 읽음. 좌표는 0~1 로 맞추고 r 은 너비 기준 비율 */
export function loadDots(url) {
    if (!parsed.has(url)) {
        parsed.set(url, fetch(url).then((res) => (res.ok ? res.text() : Promise.reject(new Error(`HTTP ${res.status}`)))).then((text) => {
            const svg = new DOMParser().parseFromString(text, 'image/svg+xml').documentElement;
            const [, , width, height] = svg.getAttribute('viewBox').split(/\s+/).map(Number);
            const alpha = Number(svg.querySelector('g')?.getAttribute('opacity') ?? 1);
            const dots = [];
            for (const path of svg.querySelectorAll('path')) {
                const color = hexToRgb(path.getAttribute('fill'));
                for (const sub of path.getAttribute('d').split('M').slice(1)) {
                    // 원은 곡선 네 개로 그려져 있어 각 구간 끝점의 범위가 곧 지름
                    const ends = [sub.match(/^\s*(-?[\d.]+)[\s,]+(-?[\d.]+)/)?.slice(1).map(Number)];
                    for (const curve of sub.matchAll(/C([^CZz]*)/g)) {
                        const n = (curve[1].match(/-?\d*\.?\d+(?:e-?\d+)?/g) ?? []).map(Number);
                        for (let i = 4; i + 1 < n.length; i += 6) {
                            ends.push([n[i], n[i + 1]]);
                        }
                    }
                    const xs = ends.map((p) => p[0]);
                    const ys = ends.map((p) => p[1]);
                    const [x0, x1, y0, y1] = [Math.min(...xs), Math.max(...xs), Math.min(...ys), Math.max(...ys)];
                    dots.push({ x: (x0 + x1) / 2 / width, y: (y0 + y1) / 2 / height, r: Math.max(x1 - x0, y1 - y0) / 2 / width, color, alpha });
                }
            }

            return dots;
        }));
    }

    return parsed.get(url);
}

/**
 * 점 묶음 캔버스
 * @param {HTMLElement} host
 * @param {{ build: (surface) => Array<{x,y,r,x2?,y2?,r2?,color,alpha?,group?}>, pointerArea?: Element, bleed?: number, state?: object }} options
 *   build 는 host 왼쪽 위 기준 px 좌표를 돌려줌 (크기가 바뀔 때마다 다시 부름)
 */
export function createDotField(host, { build, pointerArea = host, bleed = 0, trigger, className, state = dotState(), onLost }) {
    const { pointer, destroy: untrack } = trackPointer(pointerArea, host);
    let shader;
    let buffer;
    let count = 0;

    const surface = createSurface(host, {
        className,
        bleed,
        trigger,
        onLost,
        setup({ gl }) {
            shader = createProgram(gl, VERT, FRAG);
            buffer = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
            [[4, 0], [4, 4], [4, 8], [1, 12]].forEach(([size, offset], index) => {
                gl.enableVertexAttribArray(index);
                gl.vertexAttribPointer(index, size, gl.FLOAT, false, STRIDE * 4, offset * 4);
            });
            gl.enable(gl.BLEND);
            gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
        },
        onResize(self) {
            const dots = build(self);
            const data = new Float32Array(dots.length * STRIDE);
            dots.forEach((dot, i) => {
                const { x, y, r, x2 = x, y2 = y, r2 = r, color, alpha = 1, group = 0 } = dot;
                // 난수는 순서로 정해 크기를 바꿔도 같은 점이 같은 길로 움직이게 함
                const seed = (Math.sin(i * 127.1 + 11.7) * 43758.5453) % 1;
                const seed2 = (Math.sin(i * 269.5 + 3.3) * 43758.5453) % 1;
                data.set([x + bleed, y + bleed, x2 + bleed, y2 + bleed, r, r2, Math.abs(seed), Math.abs(seed2), ...color, alpha, group], i * STRIDE);
            });
            count = dots.length;
            self.gl.bufferData(self.gl.ARRAY_BUFFER, data, self.gl.STATIC_DRAW);
        },
        onDraw({ gl, width, height, ratio }, time) {
            shader.use();
            shader.f('uRes', width, height);
            shader.f('uRatio', ratio);
            shader.f('uEdge', Math.min(200, Math.min(width, height) * 0.3));
            shader.f('uFloat', state.float);
            shader.f('uRise', state.rise);
            shader.f('uTime', time);
            shader.f('uGather', state.gather);
            shader.f('uSpread', state.spread);
            shader.f('uMorph', state.morph);
            shader.f('uFocus', state.focus);
            shader.f('uShimmer', state.shimmer);
            shader.f('uForce', state.force);
            shader.f('uReach', state.reach);
            shader.f('uDrift', state.driftX, state.driftY);
            shader.f('uPointer', pointer.x + bleed, pointer.y + bleed, pointer.power);
            shader.f('uAccent', ...PURPLE);
            gl.drawArrays(gl.POINTS, 0, count);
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

/** img(도트 SVG)들을 같은 자리의 점 묶음으로 바꿈. 실패하면 null 을 돌려주고 img 를 그대로 둠 */
export async function dotsFromImages(host, images, options = {}) {
    const list = [...images];
    // 크기 지정이 없는 img 는 받은 뒤에야 자리가 정해지므로 함께 기다림
    list.forEach((img) => (img.loading = 'eager'));
    const art = await Promise.all(list.map((img) => img.decode().then(() => loadDots(img.getAttribute('src'))))).catch(() => null);
    if (!art || !host.isConnected || options.signal?.aborted) {
        return null;
    }
    const show = () => list.forEach((img) => (img.style.visibility = ''));
    const field = createDotField(host, {
        ...options,
        onLost: show,
        build() {
            const base = host.getBoundingClientRect();
            const scale = base.width / (host.offsetWidth || base.width) || 1;

            return art.flatMap((dots, i) => {
                const rect = list[i].getBoundingClientRect();
                const [left, top, w, h] = [(rect.left - base.left) / scale, (rect.top - base.top) / scale, rect.width / scale, rect.height / scale];

                return dots.map((dot) => ({ x: left + dot.x * w, y: top + dot.y * h, r: dot.r * w, color: dot.color, alpha: dot.alpha }));
            });
        },
    });
    if (!field) {
        return null;
    }
    list.forEach((img) => (img.style.visibility = 'hidden'));

    return {
        ...field,
        destroy() {
            field.destroy();
            show();
        },
    };
}
