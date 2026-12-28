// 랜딩 모션 공용 WebGL2 도우미 (라이브러리 없이 셰이더·캔버스·렌더 루프만)
import { gsap, ScrollTrigger } from '../../lib/motion';

export const PURPLE = [0x5b / 255, 0x18 / 255, 0xf1 / 255];
export const dpr = () => Math.min(window.devicePixelRatio || 1, window.innerWidth < 1024 ? 1.5 : 2);

/** 8×8 베이어 행렬 값(0~1). 디더 연출이 공통으로 씀 */
export const BAYER = `
float bayer2(vec2 a){ a = floor(a); return fract(a.x / 2. + a.y * a.y * .75); }
float bayer4(vec2 a){ return bayer2(.5 * a) * .25 + bayer2(a); }
float bayer8(vec2 a){ return bayer4(.5 * a) * .25 + bayer2(a); }
`;

/** 화면 전체를 덮는 삼각형용 정점 셰이더 */
export const QUAD_VERT = `#version 300 es
out vec2 vUv;
void main(){
    vec2 p = vec2((gl_VertexID << 1) & 2, gl_VertexID & 2);
    vUv = p;
    gl_Position = vec4(p * 2. - 1., 0., 1.);
}`;

function compile(gl, type, source) {
    const shader = gl.createShader(type);
    gl.shaderSource(shader, source.trim());
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
        throw new Error(gl.getShaderInfoLog(shader) || 'shader compile failed');
    }

    return shader;
}

/** 셰이더 두 개를 묶고 uniform 위치를 이름으로 찾아 주는 객체를 만듦 */
export function createProgram(gl, vertex, fragment) {
    const program = gl.createProgram();
    gl.attachShader(program, compile(gl, gl.VERTEX_SHADER, vertex));
    gl.attachShader(program, compile(gl, gl.FRAGMENT_SHADER, fragment));
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        throw new Error(gl.getProgramInfoLog(program) || 'program link failed');
    }
    const cache = {};
    const at = (name) => (cache[name] ??= gl.getUniformLocation(program, name));

    return {
        program,
        use: () => gl.useProgram(program),
        f: (name, ...v) => gl[`uniform${v.length}f`](at(name), ...v),
        i: (name, v) => gl.uniform1i(at(name), v),
    };
}

/**
 * 캔버스를 host 안에 만들고 보일 때만 그림. WebGL2 를 쓸 수 없으면 null
 * @param {HTMLElement} host 캔버스가 들어갈 요소 (position 이 있어야 함)
 * @param {{ className?: string, bleed?: number, margin?: number, limit?: number, trigger?: Element, onResize?: Function, onDraw: Function, onLost?: Function, setup: Function }} options
 */
export function createSurface(host, { className = '', bleed = 0, margin = 100, limit = 2, trigger = host, setup, onResize, onDraw, onLost }) {
    const canvas = document.createElement('canvas');
    const gl = canvas.getContext('webgl2', { alpha: true, antialias: false, premultipliedAlpha: true, powerPreference: 'high-performance' });
    if (!gl) {
        return null;
    }
    canvas.className = `stage-canvas ${className}`;
    canvas.setAttribute('aria-hidden', 'true');
    if (getComputedStyle(host).position === 'static') {
        host.style.position = 'relative';
    }
    canvas.style.inset = `${-bleed}px`;
    canvas.style.width = `calc(100% + ${bleed * 2}px)`;
    canvas.style.height = `calc(100% + ${bleed * 2}px)`;

    const surface = { canvas, gl, host, bleed, width: 0, height: 0, ratio: 1, active: false, alive: true };
    try {
        setup(surface);
    } catch (error) {
        console.warn('[stage]', error);

        return null;
    }
    host.append(canvas);

    const resize = () => {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        if (!surface.alive || !width || !height) {
            return;
        }
        surface.ratio = Math.min(limit, dpr());
        surface.width = width;
        surface.height = height;
        canvas.width = Math.round(width * surface.ratio);
        canvas.height = Math.round(height * surface.ratio);
        gl.viewport(0, 0, canvas.width, canvas.height);
        onResize?.(surface);
        draw(gsap.ticker.time);
    };
    const draw = (time) => {
        if (surface.alive && surface.width) {
            gl.clearColor(0, 0, 0, 0);
            gl.clear(gl.COLOR_BUFFER_BIT);
            onDraw(surface, time);
        }
    };
    const tick = (time) => surface.active && draw(time);

    const observer = new ResizeObserver(resize);
    observer.observe(host);
    gsap.ticker.add(tick);
    const visibility = ScrollTrigger.create({
        trigger,
        start: `top bottom+=${margin}`,
        end: `bottom top-=${margin}`,
        onToggle: (self) => (surface.active = self.isActive),
    });
    surface.active = visibility.isActive;

    surface.resize = resize;
    surface.destroy = () => {
        if (!surface.alive) {
            return;
        }
        surface.alive = false;
        gsap.ticker.remove(tick);
        observer.disconnect();
        visibility.kill();
        canvas.remove();
        gl.getExtension('WEBGL_lose_context')?.loseContext();
    };
    canvas.addEventListener('webglcontextlost', (event) => {
        event.preventDefault();
        if (surface.alive) {
            onLost?.();
            surface.destroy();
        }
    });
    resize();

    return surface;
}

/** host 기준 포인터 좌표를 부드럽게 따라가는 값 { x, y, power } */
export function trackPointer(target, relativeTo = target) {
    const pointer = { x: -9999, y: -9999, power: 0 };
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return { pointer, destroy() {} };
    }
    const options = { duration: 0.35, ease: 'power3' };
    const moveX = gsap.quickTo(pointer, 'x', options);
    const moveY = gsap.quickTo(pointer, 'y', options);
    const power = gsap.quickTo(pointer, 'power', { duration: 0.6, ease: 'power2' });
    const move = (event) => {
        const rect = relativeTo.getBoundingClientRect();
        const x = event.clientX - rect.left;
        const y = event.clientY - rect.top;
        if (pointer.x < -9000) {
            pointer.x = x;
            pointer.y = y;
        }
        moveX(x);
        moveY(y);
        power(1);
    };
    const leave = () => power(0);
    target.addEventListener('pointermove', move, { passive: true });
    target.addEventListener('pointerleave', leave);

    return {
        pointer,
        destroy() {
            target.removeEventListener('pointermove', move);
            target.removeEventListener('pointerleave', leave);
        },
    };
}
