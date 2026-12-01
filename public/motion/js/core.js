/* core — 수학·이징·WebGL2·텍스트 레이어 공통 도구 */
(function () {
  const MG = (window.MG = window.MG || {});

  /* ---------- 수학 ---------- */
  const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
  const lerp = (a, b, t) => a + (b - a) * t;
  const range = (t, a, b) => clamp((t - a) / (b - a));
  MG.clamp = clamp;
  MG.lerp = lerp;
  MG.range = range;
  MG.fract = (x) => x - Math.floor(x);
  MG.hash = (n) => MG.fract(Math.sin(n * 127.1 + 311.7) * 43758.5453123);
  // ?clean=1 : 히어로용. 작은 글자(라벨·본문·코드·HUD)만 빼고 큰 글자(PLAN·de sign·DEVELOP·LIVE·헤드라인)는 남김
  //   &notype=1 : 큰 글자까지 같은 움직임의 도형으로 바꿈   &dark=1 : 밝은 종이 장면을 어둡게
  MG.clean = /[?&]clean=1(&|$)/.test(location.search);
  MG.noType = MG.clean && /[?&]notype=1(&|$)/.test(location.search);
  MG.dark = MG.clean && /[?&]dark=1(&|$)/.test(location.search);
  // 판(버전)별 덮어쓰기: story/js/story.js 처럼 MG.over 에 키를 넣으면 기본값 대신 씀
  MG.ov = (key, def) => (MG.over && Object.prototype.hasOwnProperty.call(MG.over, key) ? MG.over[key] : def);
  // 충격 흔들림: 계속 떨지 않고, 충격 순간에 한 방향으로 튕긴 뒤 0.4초 안에 잦아듦 (px)
  MG.punch = (lt, at, amp, dir) => {
    const k = lt - at;
    if (k < 0 || k > 0.45) return [0, 0];
    const a = amp * Math.exp(-k * 11) * Math.cos(k * Math.PI * 2 * 7);
    return [dir[0] * a, dir[1] * a];
  };
  MG.rng = function (seed) {
    // mulberry32 — 결정적 난수 (매 실행 같은 회로·배치)
    let a = seed >>> 0;
    return function () {
      a |= 0;
      a = (a + 0x6d2b79f5) | 0;
      let t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  };

  /* ---------- 이징 ---------- */
  function bezier(x1, y1, x2, y2) {
    // CSS cubic-bezier 와 같은 곡선 (뉴턴 + 이분법)
    const cx = 3 * x1, bx = 3 * (x2 - x1) - cx, ax = 1 - cx - bx;
    const cy = 3 * y1, by = 3 * (y2 - y1) - cy, ay = 1 - cy - by;
    const sx = (t) => ((ax * t + bx) * t + cx) * t;
    const sy = (t) => ((ay * t + by) * t + cy) * t;
    const dx = (t) => (3 * ax * t + 2 * bx) * t + cx;
    return function (x) {
      if (x <= 0) return 0;
      if (x >= 1) return 1;
      let t = x;
      for (let i = 0; i < 8; i++) {
        const e = sx(t) - x;
        if (Math.abs(e) < 1e-6) return sy(t);
        const d = dx(t);
        if (Math.abs(d) < 1e-6) break;
        t -= e / d;
      }
      let lo = 0, hi = 1;
      t = x;
      for (let i = 0; i < 30; i++) {
        const v = sx(t);
        if (Math.abs(v - x) < 1e-6) break;
        if (x > v) lo = t; else hi = t;
        t = (lo + hi) / 2;
      }
      return sy(t);
    };
  }
  const E = (MG.ease = {
    lin: (t) => t,
    cubicIn: (t) => t * t * t,
    cubicOut: (t) => 1 - Math.pow(1 - t, 3),
    cubicInOut: (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2),
    quartOut: (t) => 1 - Math.pow(1 - t, 4),
    quintOut: (t) => 1 - Math.pow(1 - t, 5),
    expoIn: (t) => (t <= 0 ? 0 : Math.pow(2, 10 * t - 10)),
    expoOut: (t) => (t >= 1 ? 1 : 1 - Math.pow(2, -10 * t)),
    expoInOut: (t) =>
      t <= 0 ? 0 : t >= 1 ? 1 : t < 0.5 ? Math.pow(2, 20 * t - 10) / 2 : (2 - Math.pow(2, -20 * t + 10)) / 2,
    sineInOut: (t) => -(Math.cos(Math.PI * t) - 1) / 2,
    backOut: (t, s = 1.70158) => 1 + (s + 1) * Math.pow(t - 1, 3) + s * Math.pow(t - 1, 2),
    bezier,
  });
  E.out = bezier(0.16, 1, 0.3, 1); // 기본 등장 (빠르게 붙고 길게 감속)
  E.inOut = bezier(0.76, 0, 0.24, 1); // 장면 전환
  E.in = bezier(0.7, 0, 0.84, 0); // 퇴장 가속
  E.soft = bezier(0.45, 0, 0.2, 1);
  // 감쇠 스프링 (0→1, 약간 넘쳤다 안착)
  E.spring = (t, freq = 2.2, damp = 7) => (t <= 0 ? 0 : 1 - Math.exp(-damp * t) * Math.cos(freq * Math.PI * 2 * t));
  // 구간 트윈: t 가 a→b 를 지날 때 0→1
  MG.tw = (t, a, b, ease = E.out) => ease(range(t, a, b));
  // 등장 후 퇴장: in 구간과 out 구간을 곱함
  MG.inout = (t, a, b, c, d, ei = E.out, eo = E.in) => MG.tw(t, a, b, ei) * (1 - MG.tw(t, c, d, eo));

  /* ---------- 색 ---------- */
  MG.lin = function (hex, k = 1) {
    // '#rrggbb' → 선형 RGB 배열 (셰이더 uniform 용)
    const n = parseInt(hex.slice(1), 16);
    return [((n >> 16) & 255) / 255, ((n >> 8) & 255) / 255, (n & 255) / 255].map((c) => Math.pow(c, 2.2) * k);
  };

  /* ---------- WebGL2 ---------- */
  const G = (MG.gl = {});
  G.init = function (canvas) {
    const gl = canvas.getContext('webgl2', {
      antialias: false,
      alpha: false,
      depth: false,
      stencil: false,
      premultipliedAlpha: false,
      preserveDrawingBuffer: true,
      powerPreference: 'high-performance',
    });
    if (!gl) throw new Error('WebGL2 를 쓸 수 없는 브라우저');
    G.ctx = gl;
    G.floatRT = !!gl.getExtension('EXT_color_buffer_float');
    gl.getExtension('OES_texture_float_linear');
    G.vao = gl.createVertexArray();
    gl.bindVertexArray(G.vao);
    const buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(0);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    return gl;
  };
  G.VS = `#version 300 es
layout(location=0) in vec2 aPos;
out vec2 vUv;
void main(){ vUv = aPos*0.5+0.5; gl_Position = vec4(aPos,0.,1.); }`;

  function compile(type, src, label) {
    const gl = G.ctx;
    const s = gl.createShader(type);
    gl.shaderSource(s, src);
    gl.compileShader(s);
    if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) {
      const log = gl.getShaderInfoLog(s);
      const lines = src.split('\n').map((l, i) => String(i + 1).padStart(4) + ' ' + l).join('\n');
      console.error('[shader:' + label + ']\n' + log + '\n' + lines);
      throw new Error('셰이더 컴파일 실패: ' + label + ' — ' + log);
    }
    return s;
  }
  G.program = function (fs, label = 'prog') {
    const gl = G.ctx;
    const p = gl.createProgram();
    gl.attachShader(p, compile(gl.VERTEX_SHADER, G.VS, label + '.vs'));
    gl.attachShader(p, compile(gl.FRAGMENT_SHADER, fs, label));
    gl.bindAttribLocation(p, 0, 'aPos');
    gl.linkProgram(p);
    if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error('링크 실패: ' + label + ' ' + gl.getProgramInfoLog(p));
    const uni = {};
    const n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS);
    for (let i = 0; i < n; i++) {
      const info = gl.getActiveUniform(p, i);
      const name = info.name.replace(/\[0\]$/, '');
      uni[name] = { loc: gl.getUniformLocation(p, info.name), type: info.type, size: info.size };
    }
    return { p, uni, label };
  };
  G.use = function (prog, values, textures) {
    const gl = G.ctx;
    gl.useProgram(prog.p);
    let unit = 0;
    if (textures) {
      for (const k in textures) {
        const u = prog.uni[k];
        if (!u) continue;
        gl.activeTexture(gl.TEXTURE0 + unit);
        gl.bindTexture(gl.TEXTURE_2D, textures[k]);
        gl.uniform1i(u.loc, unit);
        unit++;
      }
    }
    for (const k in values) {
      const u = prog.uni[k];
      if (!u) continue;
      const v = values[k];
      switch (u.type) {
        case gl.FLOAT:
          if (u.size > 1) gl.uniform1fv(u.loc, v);
          else gl.uniform1f(u.loc, v);
          break;
        case gl.FLOAT_VEC2: gl.uniform2fv(u.loc, v); break;
        case gl.FLOAT_VEC3: gl.uniform3fv(u.loc, v); break;
        case gl.FLOAT_VEC4: gl.uniform4fv(u.loc, v); break;
        case gl.INT: gl.uniform1i(u.loc, v); break;
        default: break;
      }
    }
  };
  G.target = function (w, h, hdr = true) {
    const gl = G.ctx;
    const tex = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, tex);
    const useF = hdr && G.floatRT;
    gl.texImage2D(gl.TEXTURE_2D, 0, useF ? gl.RGBA16F : gl.RGBA8, w, h, 0, gl.RGBA, useF ? gl.HALF_FLOAT : gl.UNSIGNED_BYTE, null);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    const fb = gl.createFramebuffer();
    gl.bindFramebuffer(gl.FRAMEBUFFER, fb);
    gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, tex, 0);
    gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    return { fb, tex, w, h };
  };
  G.free = function (t) {
    if (!t) return;
    G.ctx.deleteFramebuffer(t.fb);
    G.ctx.deleteTexture(t.tex);
  };
  G.draw = function (target) {
    const gl = G.ctx;
    if (target) {
      gl.bindFramebuffer(gl.FRAMEBUFFER, target.fb);
      gl.viewport(0, 0, target.w, target.h);
    } else {
      gl.bindFramebuffer(gl.FRAMEBUFFER, null);
      gl.viewport(0, 0, gl.drawingBufferWidth, gl.drawingBufferHeight);
    }
    gl.bindVertexArray(G.vao);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
  };

  /* ---------- 텍스트 레이어 ----------
     2D 캔버스 하나에 R/G/B 를 서로 다른 마스크로 그림 (검정 위 'lighter' 합성).
     장면 셰이더가 채널별로 색을 입힘 → 타이포도 블룸·색수차·그레인을 같이 탐 */
  const T = (MG.text = {});
  T.init = function () {
    T.canvas = document.createElement('canvas');
    T.ctx = T.canvas.getContext('2d', { willReadFrequently: false });
    const gl = G.ctx;
    T.tex = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, T.tex);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
  };
  T.resize = function (w, h) {
    T.canvas.width = w;
    T.canvas.height = h;
  };
  T.begin = function () {
    const c = T.ctx;
    c.setTransform(1, 0, 0, 1, 0, 0);
    c.globalAlpha = 1;
    c.globalCompositeOperation = 'source-over';
    c.fillStyle = '#000';
    c.fillRect(0, 0, T.canvas.width, T.canvas.height);
    c.globalCompositeOperation = 'lighter';
    c.textBaseline = 'alphabetic';
    c.textAlign = 'left';
    return c;
  };
  T.upload = function () {
    const gl = G.ctx;
    gl.bindTexture(gl.TEXTURE_2D, T.tex);
    gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, T.canvas);
    gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
  };
  const CH = ['255,0,0', '0,255,0', '0,0,255'];
  T.ink = (ch, a = 1) => 'rgba(' + CH[ch] + ',' + clamp(a) + ')';

  // 글꼴: Archivo(라틴 디스플레이, 폭 축) · Pretendard(국문) · JetBrains Mono(기술 표기)
  T.FONT = {
    display: '"Archivo", "Pretendard Variable", Pretendard, sans-serif',
    kr: '"Pretendard Variable", Pretendard, "Archivo", sans-serif',
    mono: '"JetBrains Mono", ui-monospace, monospace',
  };
  T.font = function (c, family, weight, size, opt = {}) {
    c.font = weight + ' ' + size.toFixed(2) + 'px ' + T.FONT[family];
    if ('fontStretch' in c) c.fontStretch = opt.stretch || 'normal';
    if ('letterSpacing' in c) c.letterSpacing = (opt.track || 0).toFixed(2) + 'px';
    if ('fontKerning' in c) c.fontKerning = 'normal';
  };

  // 디코드(스크램블) 효과: 진행도 p 에 따라 왼쪽부터 원래 글자로 굳음
  const GLYPHS = '01/\\|_-=+*#<>[]:;.';
  T.decode = function (str, p, seed = 1, t = 0) {
    if (p >= 1) return str;
    if (p <= 0) return '';
    const n = str.length;
    const shown = Math.floor(n * p * 1.35);
    const fixed = Math.floor(n * p);
    let out = '';
    const tick = Math.floor(t * 24);
    for (let i = 0; i < Math.min(n, shown); i++) {
      const ch = str[i];
      if (i < fixed || ch === ' ') out += ch;
      else out += GLYPHS[Math.floor(MG.hash(i * 7.13 + seed * 31.7 + tick * 3.1) * GLYPHS.length)];
    }
    return out;
  };

  // 마스크 안에서 아래→위로 올라오는 줄 단위 등장 (편집 디자인 리빌)
  T.revealLine = function (c, text, x, y, size, p, ch, alpha = 1, clipTop = 0.95, clipBottom = 0.28) {
    if (p <= 0) return;
    const top = y - size * clipTop;
    const h = size * (clipTop + clipBottom);
    c.save();
    c.beginPath();
    c.rect(x - size, top, c.measureText(text).width + size * 2, h);
    c.clip();
    c.fillStyle = T.ink(ch, alpha);
    c.fillText(text, x, y + (1 - p) * h);
    c.restore();
  };
})();
