/* main — 타임라인 · 렌더 루프 · HUD · 조작 (장면별 시간 왜곡 beat.warp: story/js/story.js 가 씀) */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, ease: E } = MG;
  const G = MG.gl, T = MG.text, S = MG.glsl;

  const params = new URLSearchParams(location.search);
  const FREEZE = params.has('t') ? parseFloat(params.get('t')) : null;
  const SPEED = parseFloat(params.get('speed') || '1');
  const SCALE = parseFloat(params.get('scale') || '1');

  /* ---------- 비트(장면) 등록 ---------- */
  const beats = (MG.beats = MG.beats || []);
  let DUR = 0;
  function layoutBeats() {
    DUR = 0;
    beats.forEach((b, i) => {
      b.index = i;
      b.start = DUR;
      DUR += b.dur;
      b.end = DUR;
    });
    MG.DUR = DUR;
  }

  const POST = {
    bloomK: 0.6, thresh: 0.85, knee: 0.5, radius: 1, ca: 0.5, grain: 0.085, vig: 0.3,
    expo: 1, crt: 0, dis: 0, disCell: 3, lift: 0, liftCol: [0.3, 0.4, 1.0], sat: 1,
    glitch: 0, hal: 0.35, dust: 1,
  };

  // 컷 글리치: 각 장면 시작점(beat.gIn 세기) 앞뒤 0.16초에 짧게 터짐
  function cutGlitch(t) {
    let g = 0;
    for (const b of beats) {
      if (!b.gIn) continue;
      for (const s of [b.start, b.start + DUR, b.start - DUR]) {
        const d = Math.abs(t - s);
        if (d < 0.16) g = Math.max(g, b.gIn * Math.pow(1 - d / 0.16, 2));
      }
    }
    return g;
  }

  // 장면의 충격 순간(beat.hits: [{ at, amp }])에만 화면 전체를 짧게 튕김
  function shakeUV(beat, lt) {
    let x = 0, y = 0;
    (beat.hits || []).forEach((h) => {
      const p = MG.punch(lt, h.at, h.amp * L.u, [0.34, 0.94]);
      x += p[0]; y += p[1];
    });
    return [x / W, -y / H];
  }

  function warpLt(beat, lt) {
    const w = beat.warp;
    if (!w) return lt;
    if (lt <= w[0][0]) return w[0][1];
    for (let i = 1; i < w.length; i++) {
      if (lt <= w[i][0]) {
        const f = (lt - w[i - 1][0]) / Math.max(1e-6, w[i][0] - w[i - 1][0]);
        return w[i - 1][1] + (w[i][1] - w[i - 1][1]) * f;
      }
    }
    return w[w.length - 1][1];
  }

  /* ---------- 레이아웃 ---------- */
  function layout(W, H) {
    const portrait = H > W;
    const u = portrait ? W / 1080 : Math.min(W / 1920, H / 1080);
    const ox = (W - 1920 * u) / 2, oy = (H - 1080 * u) / 2;
    // 16:9 안전 영역에 통째로 맞춘 배치 (편집형 구성 장면용)
    const uc = Math.min(W / 1920, H / 1080);
    const cx0 = (W - 1920 * uc) / 2, cy0 = (H - 1080 * uc) / 2;
    return {
      W, H, u, ox, oy, portrait, uc,
      Xc: (x) => cx0 + x * uc,
      Yc: (y) => cy0 + y * uc,
      cx: W / 2, cy: H / 2,
      m: Math.max(28 * u, Math.min(W, H) * 0.04),
      X: (x) => ox + x * u,
      Y: (y) => oy + y * u,
    };
  }

  /* ---------- 상태 ---------- */
  let canvas, gl, W = 0, H = 0, L = null;
  let sceneRT = null, mips = [];
  let progPre, progDown, progUp, progComp;
  let playing = FREEZE === null;
  let clock = FREEZE === null ? 0 : FREEZE;
  let last = 0;

  function resize() {
    const dpr = Math.min(window.devicePixelRatio || 1, 2) * SCALE;
    let w = Math.round(canvas.clientWidth * dpr), h = Math.round(canvas.clientHeight * dpr);
    const maxPx = 2560 * 1440;
    if (w * h > maxPx) {
      const k = Math.sqrt(maxPx / (w * h));
      w = Math.round(w * k);
      h = Math.round(h * k);
    }
    if (w === W && h === H) return;
    W = w; H = h;
    canvas.width = W; canvas.height = H;
    G.free(sceneRT);
    mips.forEach(G.free);
    sceneRT = G.target(W, H, true);
    mips = [];
    let mw = W, mh = H;
    for (let i = 0; i < 7; i++) {
      mw = Math.max(1, Math.round(mw / 2));
      mh = Math.max(1, Math.round(mh / 2));
      mips.push(G.target(mw, mh, true));
      if (mw < 8 || mh < 8) break;
    }
    T.resize(W, H);
    L = layout(W, H);
    beats.forEach((b) => b.setup && b.setup(L));
  }

  /* ---------- HUD (모든 장면 공통 편집 프레임, B 채널) ---------- */
  function hud(c, t, beat, lt) {
    const u = L.u, m = L.m;
    const inP = tw(t, 0.06, 0.6, E.lin);
    const outP = beats.length ? tw(t, DUR - 0.95, DUR - 0.45, E.lin) : 0;
    const p = inP * (1 - outP);
    if (p <= 0) return;
    const a = 0.9;
    const s1 = Math.max(10, 16.5 * u), s2 = Math.max(9, 12 * u);
    const top = m + s1 * 0.9, bot = L.H - m;
    // 좌상: 이름 (설명 없는 부제·타임코드 같은 채움 글자는 두지 않음)
    T.font(c, 'display', 700, s1, { track: -0.01 * s1 });
    c.fillStyle = T.ink(2, a);
    c.fillText(T.decode('fuse.lab', p, 3, t), m, top);
    // 우상: 챕터
    const chP = Math.min(p, tw(lt, 0.0, 0.5, E.lin));
    c.textAlign = 'right';
    T.font(c, 'mono', 400, s2, { track: 0.12 * s2 });
    c.fillStyle = T.ink(2, a * 0.62);
    c.fillText(T.decode('(0' + (beat.index + 1) + '/0' + beats.length + ')', p, 7, t), L.W - m, top + s2 * 1.9);
    T.font(c, 'display', 600, s1, { track: -0.01 * s1 });
    c.fillStyle = T.ink(2, a);
    c.fillText(T.decode(beat.name || '', chP, 11 + beat.index, t), L.W - m, top);
    c.textAlign = 'left';
    // 우하: 진행 막대 (장면별 5칸)
    const segW = 30 * u, gap = 6 * u, hh = Math.max(1, 2 * u);
    const total = beats.length * segW + (beats.length - 1) * gap;
    let x = L.W - m - total;
    const y = bot - s2 * 0.35;
    beats.forEach((b, i) => {
      c.fillStyle = T.ink(2, a * 0.25 * p);
      c.fillRect(x, y, segW * p, hh);
      const f = i < beat.index ? 1 : i === beat.index ? clamp(lt / b.dur) : 0;
      c.fillStyle = T.ink(2, a * p);
      c.fillRect(x, y, segW * f * p, hh);
      x += segW + gap;
    });
    c.textAlign = 'left';
  }

  /* ---------- 렌더 ---------- */
  function render(tIn) {
    resize();
    const t = ((tIn % DUR) + DUR) % DUR;
    let beat = beats[beats.length - 1];
    for (const b of beats) if (t >= b.start && t < b.end) { beat = b; break; }
    const lt = t - beat.start;
    // 장면 안 시간: story.js 의 warp 표(새 시간 → 원래 시간)로 늘이거나 줄임
    const lw = warpLt(beat, lt);

    const c = T.begin();
    if (beat.text) beat.text(c, lw, t, L);
    c.setTransform(1, 0, 0, 1, 0, 0);
    c.globalAlpha = 1;
    if (!MG.clean) hud(c, t, beat, lt);
    T.upload();

    const base = { uRes: [W, H], uT: t, uLT: lw, uU: L.u };
    const U = Object.assign(base, beat.uniforms ? beat.uniforms(lw, t, L) : {});
    G.use(beat.prog, U, { uText: T.tex });
    G.draw(sceneRT);

    const P = Object.assign({}, POST, beat.post ? beat.post(lw, t, L) : {});
    P.glitch = Math.max(P.glitch, cutGlitch(t));
    if (P.glitch < 0.05) P.glitch = 0;

    // 블룸: 프리필터 → 다운 체인 → 업 체인(가산)
    G.use(progPre, { uTexel: [1 / W, 1 / H], uThresh: P.thresh, uKnee: P.knee }, { uSrc: sceneRT.tex });
    G.draw(mips[0]);
    for (let i = 1; i < mips.length; i++) {
      G.use(progDown, { uTexel: [1 / mips[i - 1].w, 1 / mips[i - 1].h] }, { uSrc: mips[i - 1].tex });
      G.draw(mips[i]);
    }
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE);
    for (let i = mips.length - 1; i > 0; i--) {
      G.use(progUp, { uTexel: [1 / mips[i].w, 1 / mips[i].h], uRadius: P.radius }, { uSrc: mips[i].tex });
      G.draw(mips[i - 1]);
    }
    gl.disable(gl.BLEND);

    G.use(progComp, {
      uRes: [W, H], uTime: t, uU: L.u,
      uBloomK: P.bloomK, uCA: P.ca, uGrain: P.grain, uVig: P.vig, uExpo: P.expo, uCRT: P.crt,
      uDis: P.dis, uDisCell: Math.max(1, Math.round(P.disCell * L.u * 2) / 2), uLift: P.lift, uLiftCol: P.liftCol, uSat: P.sat,
      uGlitch: P.glitch, uHal: P.hal, uDust: P.dust, uShake: shakeUV(beat, lw),
    }, { uScene: sceneRT.tex, uBloom: mips[0].tex });
    G.draw(null);

    MG.now = { t, beat: beat.id, lt };
    updateInfo(t, beat, lt);
  }

  /* ---------- 정보 패널 (H 키) ---------- */
  let info, fps = 0, fpsAcc = 0, fpsN = 0;
  function updateInfo(t, beat, lt) {
    if (!info || info.hidden) return;
    info.textContent =
      't ' + t.toFixed(2) + 's / ' + DUR.toFixed(1) + '   ' + beat.id + ' ' + (beat.name || '') +
      ' ' + lt.toFixed(2) + '   ' + W + '×' + H + '   ' + (fps ? fps.toFixed(0) + 'fps' : '') +
      (G.floatRT ? '' : '   (RGBA8)') + (playing ? '' : '   ❚❚');
  }

  function loop(now) {
    const dt = last ? Math.min(0.1, (now - last) / 1000) : 0;
    last = now;
    if (playing) clock += dt * SPEED;
    if (dt > 0) {
      fpsAcc += dt; fpsN++;
      if (fpsAcc > 0.5) { fps = fpsN / fpsAcc; fpsAcc = 0; fpsN = 0; }
    }
    render(clock);
    requestAnimationFrame(loop);
  }

  function seek(v) { clock = ((v % DUR) + DUR) % DUR; }

  async function fontsReady() {
    if (!document.fonts) return;
    const want = [
      ['900 100px "Archivo"', 'DEVELOP'],
      ['800 100px "Archivo"', 'design'],
      ['600 100px "Archivo"', 'Idea'],
      ['500 100px "Archivo"', 'Operate'],
      ['400 40px "JetBrains Mono"', 'TC 0123456789'],
      ['900 100px "Archivo"', 'PLAN'],
      ['500 40px "Pretendard Variable"', '아이디어에서 운영까지, 하나의 팀에서 연결합니다 생각을 형태로 작동하게 출시 이후까지 함께 작은 출시한 날부터 계획을 코드를 서비스로 흩어진 한 장의 계획으로 경험 무엇을 만들까 누구를 위해 언제까지? 필요한 화면과 기능을 직접 구현합니다 실제로 작동하는 서비스로 운영 중'],
    ];
    const all = Promise.all(want.map(([f, s]) => document.fonts.load(f, s).catch(() => null)));
    await Promise.race([all, new Promise((r) => setTimeout(r, 5000))]);
    try { await document.fonts.ready; } catch (e) { /* 무시 */ }
  }

  async function start() {
    canvas = document.getElementById('stage');
    info = document.getElementById('info');
    gl = G.init(canvas);
    T.init();
    layoutBeats();
    beats.forEach((b) => { b.prog = G.program(S.header + b.fs, 'beat-' + b.id); });
    progPre = G.program(S.prefilter, 'prefilter');
    progDown = G.program(S.down, 'down');
    progUp = G.program(S.up, 'up');
    progComp = G.program(S.composite, 'composite');
    await fontsReady();
    beats.forEach((b) => b.init && b.init());
    resize();
    document.documentElement.classList.add('ready');

    MG.renderAt = (t) => { playing = false; clock = t; render(t); return MG.now; };
    MG.play = () => { playing = true; };

    window.addEventListener('keydown', (e) => {
      if (e.code === 'Space') { playing = !playing; e.preventDefault(); }
      else if (e.code === 'ArrowRight') seek(clock + (e.shiftKey ? 1 / 30 : 0.5));
      else if (e.code === 'ArrowLeft') seek(clock - (e.shiftKey ? 1 / 30 : 0.5));
      else if (e.code === 'KeyH') info.hidden = !info.hidden;
      else if (/^Digit[1-9]$/.test(e.code)) {
        const b = beats[parseInt(e.code.slice(5), 10) - 1];
        if (b) seek(b.start);
      }
      if (!playing) render(clock);
      updateInfo(clock, MG.now ? beats.find((b) => b.id === MG.now.beat) : beats[0], MG.now ? MG.now.lt : 0);
    });

    if (FREEZE !== null) render(FREEZE);
    requestAnimationFrame(loop);
  }

  window.addEventListener('load', () => {
    start().catch((err) => {
      console.error(err);
      const el = document.getElementById('err');
      if (el) { el.hidden = false; el.textContent = String(err.message || err); }
    });
  });
})();
