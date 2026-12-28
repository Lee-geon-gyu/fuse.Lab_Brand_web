// 포트폴리오 목록의 스스로 움직이는 파티클 (WebGL2). 포인터 없이도 장면이 이어지고, 포인터는 같은 흐름을 살짝 밀기만 함
import { createProgram, createSurface, PURPLE, QUAD_VERT, trackPointer } from './gl';

const HASH = 'float hash(float n){ return fract(sin(n * 127.1 + 11.7) * 43758.5453); }';

const SHAPES_VERT = `#version 300 es
precision highp float;
uniform vec2 uRes, uLook;
uniform float uRatio, uTime, uCount, uFrom, uTo, uMix, uEnter, uLeave;
uniform vec3 uAccent;
out vec4 vColor;
out float vRadius;
${HASH}
mat2 turn(float a){ float c = cos(a), s = sin(a); return mat2(c, -s, s, c); }
// 화면을 가로지르는 물결 면
vec4 sheet(float i, float aspect){
    float cols = floor(sqrt(uCount * 2.6));
    float x = mod(i, cols) / cols - .5, z = floor(i / cols) / (uCount / cols);
    vec3 p = vec3(x * aspect * 5.2, 0., z * 3.4 - .5);
    float swell = sin(p.x * 1.5 + uTime * 1.1 + z * 2.) * .2 + sin(p.x * 3.1 - uTime * 1.5 + z * 5.) * .08 + sin(z * 7. - uTime * 1.9) * .09;
    p.y = -.62 + z * .55 + swell;
    return vec4(p, smoothstep(.02, .3, swell));
}
// 작업 화면(브라우저 창) 카드가 비스듬히 흘러감
vec4 windows(float i, float aspect){
    float card = mod(i, 6.), a = hash(i + 3.), b = hash(i + 91.), part = hash(i + 47.);
    vec2 size = vec2(.62, .42), q;
    float hot = 0.;
    if (part < .42) {
        float side = floor(a * 4.);
        q = side < 1. ? vec2(b * 2. - 1., 1.) : side < 2. ? vec2(b * 2. - 1., -1.) : side < 3. ? vec2(1., b * 2. - 1.) : vec2(-1., b * 2. - 1.);
    } else if (part < .52) {
        q = vec2(a * 2. - 1., .72);
    } else if (part < .78) {
        q = vec2(-.86 + floor(a * 26.) / 26. * .92, -.72 + floor(b * 15.) / 15. * 1.24);
        hot = step(.5, sin(q.x * 5. + q.y * 4. - uTime * 2.4 + card));
    } else {
        float row = floor(b * 5.);
        q = vec2(.2 + a * (.66 - hash(row + card) * .3), .46 - row * .26);
    }
    float x = mod(card / 6. + uTime * .035, 1.) - .5;
    vec3 p = vec3(q * size, 0.);
    p.xz = turn(.55 + sin(uTime * .5 + card) * .12) * p.xz;
    p += vec3(x * aspect * 4.4, sin(card * 2.4 + uTime * .7) * .2 + .12, .35 + .35 * sin(card * 1.7));
    return vec4(p, hot);
}
// 겹친 마름모 두 개가 엇갈려 돎
vec4 diamonds(float i, float aspect){
    float which = mod(i, 2.), a = hash(i + 5.), b = hash(i + 63.);
    float side = floor(a * 4.), t = fract(a * 4.), ring = hash(i + 29.) < .45 ? 1. : ceil(b * 7.) / 7.;
    vec2 from = side < 1. ? vec2(0., 1.) : side < 2. ? vec2(1., 0.) : side < 3. ? vec2(0., -1.) : vec2(-1., 0.);
    vec2 to = vec2(from.y, -from.x);
    vec3 p = vec3(mix(from, to, t) * ring * .86, 0.);
    p.z = (1. - ring) * .5 * (hash(i + 77.) < .5 ? -1. : 1.);
    p.xz = turn(uTime * .6 * (which * 2. - 1.)) * p.xz;
    p.x += (which - .5) * .8 + aspect * .42;
    p.y += .1 + sin(uTime * .8 + which * 2.) * .05;
    return vec4(p, 1. - which);
}
vec4 shape(float id, float i, float aspect){ return id < .5 ? sheet(i, aspect) : id < 1.5 ? windows(i, aspect) : diamonds(i, aspect); }
void main(){
    float i = float(gl_VertexID), seed = hash(i), seed2 = hash(i + 501.), aspect = uRes.x / uRes.y;
    float m = clamp(uMix * 1.6 - seed * .6, 0., 1.);
    m = m * m * m * (m * (m * 6. - 15.) + 10.);
    vec4 s = mix(shape(uFrom, i, aspect), shape(uTo, i, aspect), m);
    float hop = sin(m * 3.14159), away = max(1. - smoothstep(seed * .5, .5 + seed * .5, uEnter), uLeave * (.3 + seed * .7));
    vec3 p = s.xyz;
    // 모양이 바뀌는 동안 소용돌이로 퍼졌다가 다시 맺힘
    float ang = seed * 6.28318 + uTime * .5 + hop * 2.2;
    p += vec3(cos(ang), sin(ang), sin(ang * 2.)) * hop * (.12 + seed2 * .42);
    p += vec3(cos(ang), sin(ang) + .6, 0.) * away * (.5 + seed2 * 1.6);
    p.xz = turn(uLook.x * .1) * p.xz;
    p.yz = turn(uLook.y * .07) * p.yz;
    float view = 2.4 / max(.35, 2.4 + p.z);
    gl_Position = vec4(p.x * view / aspect, p.y * view, 0., 1.);
    vRadius = clamp((.75 + seed2 * .75) * view * uRes.y / uRatio / 900. * (1. + hop * .5), .6, 3.4) * uRatio;
    vec3 grey = mix(vec3(.35, .4, .47), vec3(1.), seed2 * .7 + s.w * .3);
    vColor = vec4(mix(grey, uAccent * 1.25, clamp(s.w * .8 + hop * .5, 0., 1.)), (.42 + s.w * .4) * clamp(view * view, .15, 1.) * (1. - away));
    gl_PointSize = vRadius * 2. + 2.;
}`;

const DOT_FRAG = `#version 300 es
precision mediump float;
in vec4 vColor;
in float vRadius;
out vec4 frag;
void main(){
    float d = length(gl_PointCoord - .5) * (vRadius * 2. + 2.);
    float a = clamp(vRadius - d + .5, 0., 1.) * vColor.a;
    frag = vec4(vColor.rgb * a, a);
}`;

// 덩어리와 입자가 같은 크기의 네모 픽셀·같은 격자. 안쪽 픽셀이 위로 흐르다 테두리를 넘으면 그대로 입자가 됨
const RISE_FRAG = `#version 300 es
precision highp float;
uniform vec2 uRes;
uniform float uRatio, uTime, uCell, uEnter, uPower, uPointer;
uniform vec3 uAccent;
out vec4 frag;
float hash2(vec2 p){ p = fract(p * vec2(.1031, .1030)); p += dot(p, p.yx + 33.33); return fract((p.x + p.y) * p.x); }
// 시안의 반원 윤곽 (칸 단위). 모양은 움직이지 않고 처음에 떠오르기만 함
float crestAt(float x, vec2 grid){ float u = x / grid.x - .5; return floor((.379 - .8 * u * u - (1. - uEnter) * .42) * grid.y); }
void main(){
    vec2 grid = uRes / uRatio / uCell, cell = floor(gl_FragCoord.xy / uRatio / uCell);
    float t = uTime, unit = grid.y / 225.;
    float up = cell.y - crestAt(cell.x, grid);
    if (up < 0.) {
        float depth = -up / grid.y;
        float flow = floor(t * (7. + 9. * hash2(vec2(cell.x, 3.))));
        float grain = hash2(vec2(cell.x + 11., cell.y - flow + 4000.));
        float shade = .16 + .72 * exp(-depth * 7.5);
        vec3 color = mix(uAccent * .2, mix(uAccent, vec3(.62, .42, 1.), .35 * shade), step(grain, shade));
        color = mix(color, vec3(.8, .7, 1.), step(-2.5, up) * (.65 + .35 * grain));
        color *= smoothstep(0., .13, cell.y / grid.y);
        frag = vec4(color, 1.);
        return;
    }
    // 반원 바깥쪽으로 완만하게 퍼짐. 시간에 따라 흔들지 않아야 칸 단위로 떨리지 않음
    float middle = grid.x * .5, guess = cell.x, glow = 0., tint = 0., height = up;
    for (int i = 0; i < 4; i++) {
        guess = middle + (cell.x + .5 - middle) / (1. + max(0., cell.y - crestAt(guess, grid)) / grid.y * .32);
    }
    // 이 칸으로 오는 출발 칸을 둘레에서 찾음. 출발 칸마다 도착 칸이 하나라 입자가 끊기거나 옆으로 길어지지 않음
    for (int j = -2; j <= 2; j++) {
        float from = floor(guess) + float(j), n = cell.y - crestAt(from, grid);
        if (n < 0. || floor(middle + (from + .5 - middle) * (1. + n / grid.y * .32)) != cell.x) { continue; }
        float near = exp(-pow((from * uCell - uPointer) / 200., 2.)) * uPower;
        for (int i = 0; i < 12; i++) {
            vec2 lane = vec2(from, float(i) * 17. + 5.);
            float a = hash2(lane), b = hash2(lane + 301.);
            float reach = (2. + 12. * a + 150. * a * a * a * a * a * a) * unit;
            float phase = t * (7. + 9. * b) * unit / reach + b * 9.;
            float life = fract(phase), dice = hash2(lane + vec2(701., floor(phase)));
            float lit = step(abs(floor(life * reach) - n), .1) * step(dice, .62 + near * .38) * (1. - life * life);
            if (lit > glow) { glow = lit; tint = step(.6, fract(dice * 37.)); height = n; }
        }
    }
    vec3 color = mix(vec3(.93, .91, 1.), uAccent * 1.45, max(tint, smoothstep(6., 0., height) * .35)) * glow;
    frag = vec4(min(color, vec3(1.)), glow);
}`;

/** 물결(0) · 작업 화면 카드(1) · 마름모(2) 사이를 오가는 파티클. state 는 장면의 GSAP 이 움직임 */
export function createShapes(host, { trigger, pointerArea, onLost }) {
    const state = { from: 0, to: 0, mix: 0, enter: 0, leave: 0 };
    const look = { x: 0, y: 0 };
    const { pointer, destroy: untrack } = trackPointer(pointerArea, host);
    let shader;
    const surface = createSurface(host, {
        trigger,
        onLost,
        setup({ gl }) {
            shader = createProgram(gl, SHAPES_VERT, DOT_FRAG);
            gl.enable(gl.BLEND);
            gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
        },
        onDraw({ gl, canvas, ratio, width, height }, time) {
            const count = width < 1024 ? 4200 : 11000;
            look.x += ((pointer.x / width - 0.5) * 2 * pointer.power - look.x) * 0.04 || 0;
            look.y += ((pointer.y / height - 0.5) * 2 * pointer.power - look.y) * 0.04 || 0;
            shader.use();
            shader.f('uRes', canvas.width, canvas.height);
            shader.f('uRatio', ratio);
            shader.f('uTime', time);
            shader.f('uCount', count);
            shader.f('uFrom', state.from);
            shader.f('uTo', state.to);
            shader.f('uMix', state.mix);
            shader.f('uEnter', state.enter);
            shader.f('uLeave', state.leave);
            shader.f('uLook', look.x, look.y);
            shader.f('uAccent', ...PURPLE);
            gl.drawArrays(gl.POINTS, 0, count);
        },
    });

    return finish(surface, state, untrack);
}

/** 픽셀 언덕: 시안의 반원은 그대로 있고, 테두리의 픽셀이 부서져 기화하듯 떠오름 */
export function createRise(host, { trigger, pointerArea, onLost }) {
    const state = { enter: 0 };
    const { pointer, destroy: untrack } = trackPointer(pointerArea, host);
    const lag = { x: 0, power: 0 };
    let shader;
    const surface = createSurface(host, {
        trigger,
        onLost,
        setup({ gl }) {
            shader = createProgram(gl, QUAD_VERT, RISE_FRAG);
        },
        onDraw({ gl, canvas, ratio, width }, time) {
            // 포인터 둘레에서 증발이 천천히 짙어졌다 옅어짐
            lag.x = lag.power < 0.02 ? pointer.x : lag.x + (pointer.x - lag.x) * 0.05;
            lag.power += (pointer.power - lag.power) * 0.04;
            shader.use();
            shader.f('uRes', canvas.width, canvas.height);
            shader.f('uRatio', ratio);
            shader.f('uTime', time);
            shader.f('uCell', Math.max(3, Math.round((width / 1920) * 4)));
            shader.f('uEnter', state.enter);
            shader.f('uPointer', lag.x);
            shader.f('uPower', lag.power);
            shader.f('uAccent', ...PURPLE);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        },
    });

    return finish(surface, state, untrack);
}

function finish(surface, state, untrack) {
    if (!surface) {
        untrack();

        return null;
    }

    return {
        state,
        destroy() {
            untrack();
            surface.destroy();
        },
    };
}
