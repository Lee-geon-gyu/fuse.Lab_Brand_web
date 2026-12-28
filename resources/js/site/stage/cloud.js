// 서비스 5종을 나타내는 3D 점 구름. 모양끼리 점 단위로 바뀌고 포인터를 따라 돎
import { gsap } from '../../lib/motion';
import { createProgram, createSurface, PURPLE, trackPointer } from './gl';

const COUNT = 7200;
const STRIDE = 10;
// 모양 크기의 기준: 그림 자리 높이 + 이만큼 (px)
const FRAME = 180;

const VERT = `#version 300 es
layout(location=0) in vec4 aFrom;
layout(location=1) in vec4 aTo;
layout(location=2) in vec2 aSeed;
uniform float uMorph, uTime, uAspect, uScale, uRatio, uHeight, uBurst, uIn;
uniform vec2 uTurn;
uniform vec3 uAccent;
out vec4 vColor;
mat3 turnY(float a){ float c = cos(a), s = sin(a); return mat3(c, 0., -s, 0., 1., 0., s, 0., c); }
mat3 turnX(float a){ float c = cos(a), s = sin(a); return mat3(1., 0., 0., 0., c, s, 0., -s, c); }
void main(){
    float t = clamp(uMorph * 1.7 - aSeed.x * .7, 0., 1.);
    t = t * t * (3. - 2. * t);
    vec3 p = mix(aFrom.xyz, aTo.xyz, t);
    float fly = sin(t * 3.14159);
    float a = aSeed.x * 6.28318, b = aSeed.y * 6.28318;
    vec3 dir = vec3(cos(a) * sin(b), cos(b), sin(a) * sin(b));
    p += dir * fly * (.25 + aSeed.y * .7);
    p = turnY(fly * 1.4) * p;
    p += dir * (1. - uIn) * (1.2 + aSeed.y * 2.);
    p += dir * sin(uTime * 1.3 + a) * .008;
    p = turnX(uTurn.y) * turnY(uTurn.x) * p;
    float z = 4.2 - p.z;
    float persp = 4.2 / z;
    gl_Position = vec4(p.x * uScale / uAspect * persp, p.y * uScale * persp, 0., 1.);
    float accent = mix(aFrom.w, aTo.w, t);
    float depth = clamp((p.z + 1.1) / 2.2, 0., 1.);
    vec3 color = mix(vec3(.36, .4, .47), vec3(1.), depth);
    color = mix(color, uAccent * 1.35, clamp(accent + fly * .8, 0., 1.));
    // 흩어진 점이 캔버스 경계에서 잘려 상자처럼 보이지 않게 타원 바깥으로 갈수록 사라짐
    float rim = 1. - smoothstep(.62, .98, length(gl_Position.xy));
    vColor = vec4(color, mix(.35, 1., depth) * smoothstep(0., .4, uIn) * rim);
    gl_PointSize = max(1.5, uHeight * .0052 * persp * mix(.75, 1.3, aSeed.y)) * (1. + accent * .35);
}`;

const FRAG = `#version 300 es
precision mediump float;
in vec4 vColor;
out vec4 frag;
void main(){
    float a = smoothstep(.5, .32, length(gl_PointCoord - .5)) * vColor.a;
    frag = vec4(vColor.rgb * a, a);
}`;

const lerp = (a, b, t) => a + (b - a) * t;

/** 선분·면 목록에서 크기에 비례해 고르게 점을 뽑음 */
function sample(parts) {
    const total = parts.reduce((sum, part) => sum + part.weight, 0);
    const out = new Float32Array(COUNT * 4);
    let index = 0;
    parts.forEach((part, i) => {
        const amount = i === parts.length - 1 ? COUNT - index : Math.min(COUNT - index, Math.round((part.weight / total) * COUNT));
        for (let n = 0; n < amount; n++, index++) {
            const [x, y, z] = part.at(Math.random(), Math.random());
            out.set([x, y, z, part.accent ? 1 : 0], index * 4);
        }
    });

    return out;
}

const line = (a, b, options = {}) => ({
    weight: Math.hypot(b[0] - a[0], b[1] - a[1], b[2] - a[2]) * (options.density ?? 1),
    accent: options.accent,
    at: (u) => a.map((v, i) => lerp(v, b[i], u) + (Math.random() - 0.5) * 0.012),
});
const plane = (o, u, v, options = {}) => ({
    weight: Math.hypot(...u) * Math.hypot(...v) * (options.density ?? 3),
    accent: options.accent,
    at: (s, t) => {
        // 면은 격자에 맞춰 찍어 디더 무늬처럼 보이게 함
        const [gs, gt] = [Math.round(s * Math.hypot(...u) * 24) / (Math.hypot(...u) * 24), Math.round(t * Math.hypot(...v) * 24) / (Math.hypot(...v) * 24)];

        return o.map((c, i) => c + u[i] * gs + v[i] * gt);
    },
});
function box(x, y, z, w, h, d, options = {}) {
    const [x0, x1, y0, y1, z0, z1] = [x - w / 2, x + w / 2, y - h / 2, y + h / 2, z - d / 2, z + d / 2];
    const parts = [];
    for (const zz of [z0, z1]) {
        parts.push(line([x0, y0, zz], [x1, y0, zz], options), line([x0, y1, zz], [x1, y1, zz], options), line([x0, y0, zz], [x0, y1, zz], options), line([x1, y0, zz], [x1, y1, zz], options));
    }
    for (const [xx, yy] of [[x0, y0], [x1, y0], [x0, y1], [x1, y1]]) {
        parts.push(line([xx, yy, z0], [xx, yy, z1], options));
    }

    return parts;
}
const disc = (x, y, z, r, options = {}) => ({
    weight: r * r * 40,
    accent: options.accent,
    at: (u, v) => [x + Math.cos(u * 6.2832) * r * Math.sqrt(v), y + Math.sin(u * 6.2832) * r * Math.sqrt(v), z],
});

// 1 데스크톱 프로그램 창
const desktop = () => sample([
    ...box(0, 0, 0, 2.3, 1.5, 0.16, { density: 1.6 }),
    plane([-1.15, 0.53, 0.08], [2.3, 0, 0], [0, 0.22, 0], { density: 5 }),
    disc(-1.02, 0.64, 0.12, 0.045, { accent: true }), disc(-0.88, 0.64, 0.12, 0.045), disc(-0.74, 0.64, 0.12, 0.045),
    line([-0.55, 0.53, 0.08], [-0.55, -0.75, 0.08]),
    ...[0.32, 0.12, -0.08, -0.28].map((y, i) => plane([-1.05, y, 0.1], [i % 2 ? 0.26 : 0.38, 0, 0], [0, 0.07, 0], { density: 9, accent: i === 0 })),
    ...box(0.02, 0.12, 0.3, 0.72, 0.5, 0.1),
    ...box(0.72, 0.12, 0.42, 0.44, 0.5, 0.1, { accent: true, density: 1.3 }),
    ...[0.14, 0.3, 0.22, 0.42, 0.34, 0.5].map((h, i) => plane([-0.36 + i * 0.22, -0.66, 0.24], [0.12, 0, 0], [0, h * 0.75, 0], { density: 7, accent: i === 5 })),
]);

// 2 React 궤도
const atom = () => sample([
    { weight: 1.6, accent: true, at: (u, v) => { const c = 2 * v - 1; const s = Math.sqrt(1 - c * c); return [0.2 * s * Math.cos(u * 6.2832), 0.2 * c, 0.2 * s * Math.sin(u * 6.2832)]; } },
    ...[0, 1, 2].map((k) => ({
        weight: 4,
        at: (u, v) => {
            const a = u * 6.2832;
            const [x, y] = [Math.cos(a) * 1.2, Math.sin(a) * 0.44];
            const t = (k * Math.PI) / 3;
            const w = (v - 0.5) * 0.07;

            return [x * Math.cos(t) - y * Math.sin(t) + w, x * Math.sin(t) + y * Math.cos(t) + w, Math.sin(a + k) * 0.34 + (Math.random() - 0.5) * 0.05];
        },
    })),
    ...[0, 1, 2].map((k) => {
        const t = (k * Math.PI) / 3;
        const a = k * 2.1 + 0.4;
        const [x, y] = [Math.cos(a) * 1.2, Math.sin(a) * 0.44];

        return { weight: 0.35, accent: true, at: (u, v) => [x * Math.cos(t) - y * Math.sin(t) + Math.cos(u * 6.28) * 0.07 * v, x * Math.sin(t) + y * Math.cos(t) + Math.sin(u * 6.28) * 0.07 * v, Math.sin(a + k) * 0.34] };
    }),
]);

// 3 반응형 기기 세 대
const devices = () => sample([
    ...box(-0.15, 0.2, -0.35, 1.9, 1.15, 0.07, { density: 1.3 }),
    plane([-1.0, 0.32, -0.3], [1.7, 0, 0], [0, 0.36, 0], { density: 2.6 }),
    ...[0, 1, 2].map((i) => plane([-1.0 + i * 0.58, -0.22, -0.3], [0.48, 0, 0], [0, 0.4, 0], { density: 2.2 })),
    line([-0.15, -0.38, -0.35], [-0.15, -0.72, -0.35], { density: 3 }), line([-0.6, -0.74, -0.35], [0.3, -0.74, -0.35], { density: 2 }),
    ...box(0.72, -0.2, 0.2, 0.7, 0.95, 0.06, { density: 1.3 }),
    plane([0.43, -0.02, 0.24], [0.58, 0, 0], [0, 0.22, 0], { density: 4 }), plane([0.43, -0.6, 0.24], [0.26, 0, 0], [0, 0.46, 0], { density: 3 }), plane([0.75, -0.6, 0.24], [0.26, 0, 0], [0, 0.46, 0], { density: 3 }),
    ...box(-0.85, -0.38, 0.55, 0.36, 0.74, 0.05, { accent: true, density: 1.8 }),
    plane([-0.98, -0.16, 0.58], [0.26, 0, 0], [0, 0.14, 0], { density: 8 }), plane([-0.98, -0.64, 0.58], [0.26, 0, 0], [0, 0.38, 0], { density: 5 }),
]);

// 4 쌓아 올린 화면 층과 커서
const layers = () => {
    const tilt = ([x, y, z]) => [(x - z) * 0.62, y * 0.85 + 0.1 - (x + z) * 0.24, (x + z) * 0.5];
    const wrap = (part) => ({ ...part, at: (u, v) => tilt(part.at(u, v)) });
    const sheet = (y, accent) => [
        line([-0.9, y, -0.9], [0.9, y, -0.9], { density: 1.8, accent }), line([0.9, y, -0.9], [0.9, y, 0.9], { density: 1.8, accent }),
        line([0.9, y, 0.9], [-0.9, y, 0.9], { density: 1.8, accent }), line([-0.9, y, 0.9], [-0.9, y, -0.9], { density: 1.8, accent }),
    ];

    return sample([
        ...sheet(-0.62), plane([-0.9, -0.62, -0.9], [1.8, 0, 0], [0, 0, 1.8], { density: 1.2 }),
        ...sheet(-0.1), plane([-0.75, -0.1, -0.75], [0.5, 0, 0], [0, 0, 1.5], { density: 2.4 }), plane([-0.1, -0.1, -0.75], [0.85, 0, 0], [0, 0, 0.65], { density: 2.4 }), plane([-0.1, -0.1, 0.05], [0.85, 0, 0], [0, 0, 0.7], { density: 2.4 }),
        ...sheet(0.42, true), plane([-0.75, 0.42, -0.75], [1.5, 0, 0], [0, 0, 0.25], { density: 5 }), plane([-0.2, 0.42, -0.2], [0.7, 0, 0], [0, 0, 0.3], { density: 6, accent: true }),
    ].map(wrap).concat([
        line([0.2, 1.05, 0.5], [0.2, 0.55, 0.5], { density: 4 }), line([0.2, 1.05, 0.5], [0.56, 0.69, 0.5], { density: 4 }), line([0.2, 0.55, 0.5], [0.32, 0.67, 0.5], { density: 4 }), line([0.32, 0.67, 0.5], [0.56, 0.69, 0.5], { density: 4 }),
    ]));
};

// 5 토러스 매듭
const knot = () => sample([{
    weight: 1,
    at: (u, v) => {
        const point = (t) => {
            const r = 0.72 + 0.3 * Math.cos(3 * t);

            return [r * Math.cos(2 * t), r * Math.sin(2 * t), 0.42 * Math.sin(3 * t)];
        };
        const t = (Math.round(u * 260) / 260) * Math.PI * 2;
        const [p, q] = [point(t), point(t + 0.01)];
        const dir = q.map((c, i) => c - p[i]);
        const len = Math.hypot(...dir);
        const [dx, dy, dz] = dir.map((c) => c / len);
        const side = [dy, -dx, 0];
        const sl = Math.hypot(...side) || 1;
        const s = side.map((c) => c / sl);
        const up = [dy * s[2] - dz * s[1], dz * s[0] - dx * s[2], dx * s[1] - dy * s[0]];
        const a = (Math.round(v * 22) / 22) * Math.PI * 2;

        return p.map((c, i) => c + (s[i] * Math.cos(a) + up[i] * Math.sin(a)) * 0.19);
    },
}]).map((value, i, all) => (i % 4 === 3 ? (all[i - 1] > 0.38 ? 1 : 0) : value));

const SHAPES = [desktop, atom, devices, layers, knot];
const made = [];
const shapeAt = (index) => (made[index] ??= SHAPES[index]());

/** 스크롤 도중 끊기지 않게 한가할 때 모양을 하나씩 미리 만들어 두는 작업 목록 */
export const cloudJobs = SHAPES.map((_, index) => () => shapeAt(index));

/** @returns {{ show: (index: number) => void, state: object, destroy: Function } | null} */
export function createCloud(host, { pointerArea = host, trigger, bleed = 0 } = {}) {
    const shapes = SHAPES.map((_, index) => shapeAt(index));
    const seeds = new Float32Array(COUNT * 2).map(() => Math.random());
    const state = { morph: 1, enter: 1, turn: 0 };
    const { pointer, destroy: untrack } = trackPointer(pointerArea, host);
    let shader;
    let current = 0;
    let from = shapes[0].slice();
    const pack = () => {
        const data = new Float32Array(COUNT * STRIDE);
        for (let i = 0; i < COUNT; i++) {
            data.set(from.subarray(i * 4, i * 4 + 4), i * STRIDE);
            data.set(shapes[current].subarray(i * 4, i * 4 + 4), i * STRIDE + 4);
            data.set(seeds.subarray(i * 2, i * 2 + 2), i * STRIDE + 8);
        }

        return data;
    };
    const surface = createSurface(host, {
        className: 'stage-canvas--cloud',
        trigger,
        bleed,
        setup({ gl }) {
            shader = createProgram(gl, VERT, FRAG);
            gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
            gl.bufferData(gl.ARRAY_BUFFER, pack(), gl.DYNAMIC_DRAW);
            [[4, 0], [4, 4], [2, 8]].forEach(([size, offset], index) => {
                gl.enableVertexAttribArray(index);
                gl.vertexAttribPointer(index, size, gl.FLOAT, false, STRIDE * 4, offset * 4);
            });
            gl.enable(gl.BLEND);
            gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
        },
        onDraw({ gl, canvas, width, height, ratio }, time) {
            // 왼쪽 목록처럼 먼 곳을 가리켜도 옆면만 보일 만큼 돌지 않게 -1~1 로 눌러 담음
            const px = pointer.power * Math.tanh((pointer.x + bleed) / width - 0.5);
            const py = pointer.power * Math.tanh((pointer.y + bleed) / height - 0.5);
            // 여백(bleed)을 넓혀도 모양 크기는 그대로 두는 비율
            const fit = (height - bleed * 2 + FRAME) / height;
            shader.use();
            shader.f('uMorph', state.morph);
            shader.f('uIn', state.enter);
            shader.f('uTime', time);
            shader.f('uAspect', width / height);
            shader.f('uScale', 0.72 * fit);
            shader.f('uHeight', (canvas.height / Math.max(1, ratio)) * ratio * fit);
            shader.f('uTurn', Math.sin(time * 0.45) * 0.26 + px * 0.32 + state.turn, 0.16 + Math.sin(time * 0.31) * 0.08 + py * 0.22);
            shader.f('uAccent', ...PURPLE);
            gl.drawArrays(gl.POINTS, 0, COUNT);
        },
    });
    if (!surface) {
        untrack();

        return null;
    }

    return {
        state,
        surface,
        show(index) {
            if (index === current || !surface.alive) {
                return;
            }
            // 바뀌는 도중이면 지금 보이는 위치에서 이어서 출발
            const target = shapes[current];
            const mixed = new Float32Array(from.length);
            for (let i = 0; i < COUNT; i++) {
                const raw = Math.min(1, Math.max(0, state.morph * 1.7 - seeds[i * 2] * 0.7));
                const t = raw * raw * (3 - 2 * raw);
                for (let k = 0; k < 4; k++) {
                    mixed[i * 4 + k] = lerp(from[i * 4 + k], target[i * 4 + k], t);
                }
            }
            from = mixed;
            current = index;
            surface.gl.bufferData(surface.gl.ARRAY_BUFFER, pack(), surface.gl.DYNAMIC_DRAW);
            state.morph = 0;
            gsap.to(state, { morph: 1, duration: 1.3, ease: 'power2.out', overwrite: true });
        },
        destroy() {
            untrack();
            gsap.killTweensOf(state);
            surface.destroy();
        },
    };
}
