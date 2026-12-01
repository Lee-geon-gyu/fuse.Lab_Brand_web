/* 06 FUSE (디더판) — 회로가 칩으로 모여 섬광 → 충격파 → 가운데 로고 자리가 비워진 채로 회로가 그 자리를 가리킴
   화면 전체를 사이트 `최종` 프레임의 디더링 섹션 같은 점 격자로 찍음: 칸마다 밝기를 재서 4×4 디더로 점을 켬
   점 간격은 기기 픽셀 정수로 맞춤 (히어로 상자 크기에서도 간격이 고르게). 원본은 상위 js/beat-e-fuse.js
   로고는 사용자가 직접 넣음 (LOGO_SLOT: 1920×1080 기준 좌표, README 참고) */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, lerp, ease: E, text: T } = MG;

  const DUR = 4.4;
  const FLASH = 1.1; // 회로가 모두 도착하고 터지는 순간 (local)
  const NP = 48;
  // 로고 자리 (1920×1080 기준, 중심 x·y 와 폭·높이)
  const LOGO_SLOT = { x: 960, y: 500, w: 680, h: 300 };
  MG.LOGO_SLOT = LOGO_SLOT;

  let traces = [], chip = null, slot = null;
  let PITCH = 7, DOT = 3, UNIT = 1; // 점 격자 (setup 에서 화면 크기로 다시 정함)
  let comps = [], ics = [], layer2 = null;

  function inExcl(x, y, pad) {
    return Math.abs(x - slot.cx) < slot.hw + pad && y > slot.cy - slot.hh - pad && y < slot.bot + pad;
  }
  function segDir(tr, s) {
    const { pts, cum } = tr;
    for (let i = 1; i < pts.length; i++) if (s <= cum[i]) {
      const dx = pts[i][0] - pts[i - 1][0], dy = pts[i][1] - pts[i - 1][1], l = Math.hypot(dx, dy) || 1;
      return [dx / l, dy / l];
    }
    return [1, 0];
  }

  // 기판 디테일: 저항·콘덴서 풋프린트(회로 위), IC, 비아 무리, 얇은 2층 배선 (정적인 것은 미리 그려 둠)
  function buildDetail(L) {
    const u = L.u;
    const rnd = MG.rng(7341);
    comps = [];
    let rn = 1, cn = 1, tn = 1;
    traces.forEach((tr) => {
      const n = rnd() < 0.75 ? (rnd() < 0.35 ? 2 : 1) : 0;
      for (let k = 0; k < n; k++) {
        const s = tr.total * (0.12 + rnd() * 0.5);
        const p = pointAt(tr, s);
        if (inExcl(p[0], p[1], 40 * u) || p[0] < 0 || p[1] < 0 || p[0] > L.W || p[1] > L.H) continue;
        const r = rnd();
        const kind = r < 0.5 ? 'R' : r < 0.85 ? 'C' : 'TP';
        const name = kind === 'R' ? 'R' + rn++ : kind === 'C' ? 'C' + cn++ : 'TP' + tn++;
        comps.push({ tr, s, p, d: segDir(tr, s), kind, name, side: rnd() < 0.5 ? -1 : 1 });
      }
    });
    // IC 배치 (사분면, 로고 자리·HUD 피함)
    // 네 칩 = 기획·디자인·개발·운영. 회로가 이들에서 가운데 하나로 모임
    const spots = [[330, 250, 'U1', 'PLAN'], [1600, 236, 'U2', 'DESIGN'], [300, 830, 'U3', 'DEV'], [1626, 846, 'U4', 'OPS']];
    ics = spots.map(([x, y, a, b]) => ({ x: L.X(x), y: L.Y(y), a, b }));
    // 정적 레이어
    layer2 = document.createElement('canvas');
    layer2.width = L.W; layer2.height = L.H;
    const g = layer2.getContext('2d');
    g.strokeStyle = '#00ff00';
    g.fillStyle = '#00ff00';
    g.lineWidth = PITCH * 0.55;
    // 얇은 2층 배선: 격자 위 직각·45° 경로
    for (let i = 0; i < 46; i++) {
      let x = rnd() * L.W, y = rnd() * L.H;
      if (inExcl(x, y, 60 * u)) continue;
      g.globalAlpha = 0.35 + rnd() * 0.3;
      g.beginPath();
      g.moveTo(x, y);
      let dir = Math.floor(rnd() * 4);
      for (let k = 0; k < 4; k++) {
        const len = (40 + rnd() * 180) * u;
        const ang = (dir * Math.PI) / 2 + (rnd() < 0.3 ? Math.PI / 4 : 0);
        const nx = x + Math.cos(ang) * len, ny = y + Math.sin(ang) * len;
        if (inExcl(nx, ny, 50 * u) || inExcl((x + nx) / 2, (y + ny) / 2, 50 * u)) break;
        g.lineTo(nx, ny);
        x = nx; y = ny;
        dir = (dir + (rnd() < 0.5 ? 1 : 3)) % 4;
      }
      g.stroke();
      g.beginPath();
      g.arc(x, y, 2.4 * u, 0, Math.PI * 2);
      g.stroke();
    }
    // 비아 무리
    for (let i = 0; i < 9; i++) {
      const cx = rnd() * L.W, cy = rnd() * L.H;
      if (inExcl(cx, cy, 90 * u)) continue;
      g.globalAlpha = 0.6;
      for (let a = 0; a < 4; a++) for (let b = 0; b < 3; b++) {
        g.beginPath();
        g.arc(cx + a * 10 * u, cy + b * 10 * u, 2 * u, 0, Math.PI * 2);
        g.stroke();
      }
    }
  }

  function pointAt(tr, s) {
    const { pts, cum } = tr;
    s = clamp(s, 0, tr.total);
    for (let i = 1; i < pts.length; i++) {
      if (s <= cum[i]) {
        const f = (s - cum[i - 1]) / Math.max(1e-6, cum[i] - cum[i - 1]);
        return [lerp(pts[i - 1][0], pts[i][0], f), lerp(pts[i - 1][1], pts[i][1], f)];
      }
    }
    return pts[pts.length - 1];
  }
  function strokePartial(c, tr, s0, s1) {
    const { pts, cum } = tr;
    if (s1 <= s0) return;
    c.beginPath();
    const a = pointAt(tr, s0);
    c.moveTo(a[0], a[1]);
    for (let i = 1; i < pts.length; i++) if (cum[i] > s0 && cum[i] < s1) c.lineTo(pts[i][0], pts[i][1]);
    const b = pointAt(tr, s1);
    c.lineTo(b[0], b[1]);
    c.stroke();
  }

  // 칩의 네 변 핀에서 바깥으로: 직선 → 45° 사선 → 직선 (바깥 핀이 먼저 꺾여 교차 없음)
  function buildTraces(L) {
    const u = L.u;
    const rnd = MG.rng(20261129);
    const half = 56 * u;
    const pitch = 12 * u;
    const pinsPerSide = 9;
    const out = [];
    const sides = [
      { n: [0, -1], t: [1, 0] },
      { n: [1, 0], t: [0, 1] },
      { n: [0, 1], t: [-1, 0] },
      { n: [-1, 0], t: [0, -1] },
    ];
    const reach = Math.hypot(L.W, L.H) * 0.62;
    const C = [slot.cx, slot.cy];
    sides.forEach((sd, si) => {
      const mid = (pinsPerSide - 1) / 2;
      const groupLen = [(110 + rnd() * 90) * u, (110 + rnd() * 90) * u];
      for (let k = 0; k < pinsPerSide; k++) {
        const off = (k - mid) * pitch;
        const side = Math.sign(off);
        const ak = Math.abs(k - mid);
        const px = C[0] + sd.n[0] * half + sd.t[0] * off;
        const py = C[1] + sd.n[1] * half + sd.t[1] * off;
        const pts = [[px, py]];
        const s1 = (26 + (mid - ak) * 12 * 0.42 + rnd() * 4) * u;
        let x = px + sd.n[0] * s1, y = py + sd.n[1] * s1;
        pts.push([x, y]);
        if (side !== 0) {
          const dl = groupLen[side > 0 ? 1 : 0] * (0.55 + 0.45 * (ak / mid));
          const dx = (sd.n[0] + sd.t[0] * side) / Math.SQRT2, dy = (sd.n[1] + sd.t[1] * side) / Math.SQRT2;
          x += dx * dl; y += dy * dl;
          pts.push([x, y]);
        }
        const toEdge = rnd() < 0.5;
        const len = toEdge ? reach : (220 + rnd() * 380) * u;
        x += sd.n[0] * len; y += sd.n[1] * len;
        pts.push([x, y]);
        pts.reverse(); // 바깥 끝 → 핀 (모이는 방향으로 그려짐)
        let total = 0;
        const cum = [0];
        for (let i = 1; i < pts.length; i++) {
          total += Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]);
          cum.push(total);
        }
        const speed = (toEdge ? 2700 : 1500 + rnd() * 600) * u;
        const arrive = 0.42 + rnd() * 0.5 + (si % 2) * 0.04;
        const startT = Math.max(0.04, arrive - total / speed);
        const tr = { pts, cum, total, via: !toEdge, startT, arrive, seed: rnd() };
        // 로고 자리 경계에 닿는 거리 (섬광 뒤에는 그 안쪽을 지움)
        let enter = total;
        for (let s = 0; s <= total; s += 2) {
          const p = pointAt(tr, s);
          if (Math.abs(p[0] - slot.cx) < slot.hw && p[1] > slot.cy - slot.hh && p[1] < slot.bot) { enter = s; break; }
        }
        tr.enter = enter;
        out.push(tr);
      }
    });
    return { list: out, half };
  }

  function setup(L) {
    const u = L.u;
    UNIT = u;
    PITCH = Math.max(4, Math.floor(7 * u + 0.5));
    DOT = Math.max(2, Math.round(PITCH * 0.42));
    slot = { cx: L.X(LOGO_SLOT.x), cy: L.Y(LOGO_SLOT.y), hw: (LOGO_SLOT.w / 2) * u, hh: (LOGO_SLOT.h / 2) * u };
    slot.bot = slot.cy + slot.hh + 215 * u; // 로고 자리 + 태그라인까지 비움
    const r = buildTraces(L);
    traces = r.list;
    chip = { half: r.half };
    buildDetail(L);
  }

  // 섬광 순간의 충격 (다른 장면과 같은 방식의 한 번 튕김)
  function shakeAt(lt, u) {
    return MG.punch(lt, FLASH, MG.ov('fuse.punch', 9) * u, [0.34, 0.94]);
  }

  function state(lt) {
    return {
      chipIn: tw(lt, 0.02, 0.3, E.out),
      chipOut: tw(lt, FLASH - 0.02, FLASH + 0.1, E.lin),
      before: 1 - tw(lt, FLASH, FLASH + 0.08, E.lin),
      after: tw(lt, FLASH + 0.12, FLASH + 0.5, E.out) * (1 - tw(lt, 3.3, 3.75, E.soft)),
      tag1: tw(lt, 1.42, 1.85, E.out),
      tag2: tw(lt, 1.55, 2.0, E.lin),
      out: tw(lt, 3.45, 3.9, E.lin),
    };
  }

  function text(c, lt, t, L) {
    const u = L.u;
    const st = state(lt);
    const sh = shakeAt(lt, u);
    c.setTransform(1, 0, 0, 1, sh[0], sh[1]);
    c.lineWidth = PITCH * 0.55;
    c.lineCap = 'butt';
    c.lineJoin = 'miter';

    /* G: 정적 기판 레이어 (얇은 2층 배선·비아·실크 문구) */
    const baseA = tw(lt, 0.25, 0.8, E.lin) * (1 - tw(lt, 3.3, 3.75, E.soft));
    if (baseA > 0 && layer2) {
      c.globalAlpha = 0.24 * baseA;
      c.drawImage(layer2, 0, 0);
      c.globalAlpha = 1;
    }
    /* G: 회로 — 섬광 전에는 칩까지, 섬광 뒤에는 로고 자리 경계에서 멈춤 */
    if (st.before > 0) {
      for (const tr of traces) {
        const p = range(lt, tr.startT, tr.arrive);
        if (p <= 0) continue;
        c.strokeStyle = T.ink(1, 0.9 * st.before);
        strokePartial(c, tr, 0, tr.total * p);
        if (tr.via) {
          c.beginPath();
          c.arc(tr.pts[0][0], tr.pts[0][1], 3.6 * u, 0, Math.PI * 2);
          c.stroke();
        }
      }
    }
    if (st.after > 0) {
      for (const tr of traces) {
        const end = tr.enter - 10 * u;
        if (end <= 0) continue;
        c.strokeStyle = T.ink(1, 0.55 * st.after);
        strokePartial(c, tr, 0, end);
        const e = pointAt(tr, end);
        c.fillStyle = T.ink(1, 0.85 * st.after);
        c.fillRect(e[0] - 2.2 * u, e[1] - 2.2 * u, 4.4 * u, 4.4 * u);
        if (tr.via) {
          c.beginPath();
          c.arc(tr.pts[0][0], tr.pts[0][1], 3.6 * u, 0, Math.PI * 2);
          c.stroke();
        }
      }
    }
    /* G: 부품 풋프린트 (회로 머리가 지나간 뒤 나타남) */
    T.font(c, 'mono', 400, 9 * u, { track: 0.8 * u });
    comps.forEach((cp) => {
      const tr = cp.tr;
      const head = st.before > 0 ? tr.total * range(lt, tr.startT, tr.arrive) : tr.enter - 10 * u;
      if (cp.s > head) return;
      const a = Math.max(st.before * (lt < FLASH ? 1 : 0), st.after) * tw(lt, tr.startT + (cp.s / tr.total) * (tr.arrive - tr.startT), tr.startT + (cp.s / tr.total) * (tr.arrive - tr.startT) + 0.15, E.lin);
      if (a <= 0.01) return;
      c.save();
      c.translate(cp.p[0], cp.p[1]);
      c.rotate(Math.atan2(cp.d[1], cp.d[0]));
      c.fillStyle = T.ink(1, 0.95 * a);
      c.strokeStyle = T.ink(1, 0.85 * a);
      c.lineWidth = PITCH * 0.5;
      if (cp.kind === 'R') {
        c.fillRect(-11 * u, -3.5 * u, 5 * u, 7 * u); c.fillRect(6 * u, -3.5 * u, 5 * u, 7 * u);
        c.strokeRect(-6 * u, -4.5 * u, 12 * u, 9 * u);
      } else if (cp.kind === 'C') {
        c.fillRect(-9 * u, -5 * u, 6 * u, 10 * u); c.fillRect(3 * u, -5 * u, 6 * u, 10 * u);
        c.strokeRect(-12 * u, -7.5 * u, 24 * u, 15 * u);
      } else {
        c.beginPath(); c.arc(0, 0, 5 * u, 0, Math.PI * 2); c.stroke();
        c.beginPath(); c.arc(0, 0, 2 * u, 0, Math.PI * 2); c.fill();
      }
      c.restore();
    });
    /* G: IC */
    const icA = tw(lt, 0.45, 0.85, E.out) * (1 - tw(lt, 3.3, 3.75, E.soft));
    if (icA > 0) {
      ics.forEach((ic, i) => {
        const w = 64 * u, h = 38 * u;
        c.strokeStyle = T.ink(1, 0.75 * icA);
        c.lineWidth = PITCH * 0.55;
        c.strokeRect(ic.x - w / 2, ic.y - h / 2, w, h);
        c.fillStyle = T.ink(1, 0.8 * icA);
        for (let k = 0; k < 5; k++) {
          const px = ic.x - w / 2 + 8 * u + k * 12 * u;
          c.fillRect(px, ic.y - h / 2 - 6 * u, 4 * u, 6 * u);
          c.fillRect(px, ic.y + h / 2, 4 * u, 6 * u);
        }
        c.beginPath(); c.arc(ic.x - w / 2 + 7 * u, ic.y - h / 2 + 7 * u, 2 * u, 0, Math.PI * 2); c.fill();
        T.font(c, 'mono', 600, 10 * u, { track: 1.2 * u });
        c.textAlign = 'center';
        c.fillStyle = T.ink(2, 0.75 * icA);
        if (!MG.clean) c.fillText(T.decode(ic.b, icA, 60 + i, t), ic.x, ic.y + 4 * u);
        c.textAlign = 'left';
      });
    }
    if (st.chipIn > 0 && st.chipOut < 1) {
      const a = st.chipIn * (1 - st.chipOut);
      const h = chip.half * lerp(0.6, 1, st.chipIn);
      const cx = slot.cx, cy = slot.cy;
      c.strokeStyle = T.ink(1, a);
      c.lineWidth = PITCH * 0.6;
      c.strokeRect(cx - h, cy - h, h * 2, h * 2);
      const h2 = h * 0.46;
      c.strokeRect(cx - h2, cy - h2, h2 * 2, h2 * 2);
      c.fillStyle = T.ink(1, a * 0.9);
      for (let k = -4; k <= 4; k++) {
        const o = k * 12 * u * lerp(0.6, 1, st.chipIn);
        const pw = 3 * u, pl = 7 * u;
        c.fillRect(cx + o - pw / 2, cy - h - pl, pw, pl);
        c.fillRect(cx + o - pw / 2, cy + h, pw, pl);
        c.fillRect(cx - h - pl, cy + o - pw / 2, pl, pw);
        c.fillRect(cx + h, cy + o - pw / 2, pl, pw);
      }
    }

    c.setTransform(1, 0, 0, 1, 0, 0);
    /* B: 태그라인 (로고 자리 아래, HUD 와 같은 채널) */
    const ky = slot.cy + slot.hh + 92 * u;
    if (st.tag1 > 0 && st.out < 1 && !MG.clean) {
      T.font(c, 'kr', 500, 25 * u, { track: -0.2 * u });
      c.textAlign = 'center';
      const k1 = '아이디어에서 운영까지, 하나의 팀에서 연결합니다';
      const wdt = c.measureText(k1).width;
      c.save();
      c.beginPath();
      c.rect(slot.cx - wdt / 2 - 4, ky - 32 * u, (wdt + 8) * st.tag1, 46 * u);
      c.clip();
      c.fillStyle = T.ink(2, 0.9 * (1 - st.out));
      c.fillText(k1, slot.cx, ky);
      c.restore();
      T.font(c, 'mono', 400, 12 * u, { track: 2.6 * u });
      c.fillStyle = T.ink(2, 0.55 * (1 - st.out));
      c.fillText(T.decode(MG.ov('fuse.en', 'PLANNING — DESIGN — DEVELOPMENT — OPERATION'), st.tag2, 21, t), slot.cx, ky + 42 * u);
      c.textAlign = 'left';
    }
  }

  function uniforms(lt, t, L) {
    const u = L.u;
    const st = state(lt);
    const pulse = new Float32Array(NP * 3);
    let n = 0;
    // 섬광 전: 각 회로의 그리기 머리
    if (lt < FLASH + 0.1) {
      for (const tr of traces) {
        if (n >= NP) break;
        const p = range(lt, tr.startT, tr.arrive);
        if (p <= 0 || lt > tr.arrive + 0.1) continue;
        const pt = pointAt(tr, tr.total * p);
        const fade = lt > tr.arrive ? 1 - (lt - tr.arrive) / 0.1 : Math.min(1, p * 6);
        pulse.set([pt[0], pt[1], fade * (0.7 + tr.seed * 0.6)], n * 3);
        n++;
      }
    }
    // 섬광 뒤: 로고 자리로 흘러드는 잔잔한 신호
    if (st.after > 0) {
      traces.forEach((tr, i) => {
        if (n >= NP || i % 3) return;
        const end = tr.enter - 10 * u;
        if (end <= 0) return;
        const period = 1.1 + tr.seed * 0.6;
        const ph = MG.fract((lt - FLASH) / period + tr.seed);
        const pt = pointAt(tr, ph * end);
        pulse.set([pt[0], pt[1], Math.sin(ph * Math.PI) * st.after * 0.55], n * 3);
        n++;
      });
    }
    const arrived = traces.filter((tr) => lt > tr.arrive).length / Math.max(1, traces.length);
    const sh = shakeAt(lt, u);
    const k = lt - FLASH;
    return {
      uPulse: pulse,
      uNP: n,
      uTrace: Math.max(st.before, st.after),
      uChip: [slot.cx + sh[0], slot.cy + sh[1], chip.half, st.chipIn * (1 - st.chipOut)],
      uCharge: arrived * (1 - st.chipOut),
      uSpark: [slot.cx + sh[0], slot.cy + sh[1], k > 0 ? Math.exp(-k * 6.5) * 1.8 : 0],
      uRing: [slot.cx, slot.cy, k > 0 ? E.out(clamp(k / 0.9)) * Math.hypot(L.W, L.H) * 0.55 : 0, k > 0 ? 1 - clamp(k / 0.85) : 0],
      uStarPt: 1 - tw(lt, 0, 0.3, E.cubicOut),
      uStarC: [L.cx, L.cy],
      uSlot: [slot.cx, (slot.cy - slot.hh + slot.bot) / 2, slot.hw, (slot.bot - slot.cy + slot.hh) / 2],
      uShake: sh,
      uPitch: PITCH,
      uDot: DOT,
    };
  }

  function post(lt) {
    const k = lt - FLASH;
    const hit = k > 0 ? Math.exp(-k * 7) : 0;
    return {
      bloomK: 0.38 + hit * 0.7,
      thresh: 0.9,
      ca: 0.2 + hit * 1.6,
      vig: 0.35,
      expo: 1 + hit * 0.25,
      glitch: hit * 0.5,
      dis: tw(lt, 3.6, 4.3, E.lin),
      disCell: PITCH / UNIT,
    };
  }

  const fs = `
uniform vec3 uPulse[${NP}];
uniform int uNP;
uniform float uTrace, uCharge, uStarPt, uPitch, uDot;
uniform vec4 uChip, uRing, uSlot;
uniform vec3 uSpark;
uniform vec2 uShake, uStarC;
// 칸 하나의 밝기 (칸 중심 기준 좌표 sp). 선은 칸 안 네 곳 중 가장 밝은 값
vec3 cellCol(vec2 sp, float P){
  float u = uU;
  vec2 dp = sp - uShake;
  float q = P*.25;
  vec4 tx = max(max(txAt(sp + vec2(-q, -q)), txAt(sp + vec2(q, -q))), max(txAt(sp + vec2(-q, q)), txAt(sp + vec2(q, q))));
  vec3 col = vec3(0.);
  // 회로(진한 선)는 칸마다 빠짐없이 켜지게, 옅은 2층 배선은 성기게
  float g = max(tx.g*1.2, smoothstep(.22, .4, tx.g));
  col += vec3(.36,.40,.50) * g * uTrace;
  vec2 cq = abs(dp - uChip.xy);
  float chipIn = step(max(cq.x,cq.y), uChip.z*.46);
  col += vec3(.35,.45,1.) * chipIn * uCharge * uChip.w * 1.4;
  col += vec3(.2,.3,1.) * exp(-length(dp-uChip.xy)/(90.*u)) * uCharge * uChip.w * .5;
  for(int i=0;i<${NP};i++){
    if(i>=uNP) break;
    vec3 p = uPulse[i];
    float d = length(dp - p.xy);
    col += (vec3(1.,.98,.95)*exp(-d/(P*.75))*2.6 + vec3(.25,.45,1.)*exp(-d/(14.*u))*.5) * p.z;
  }
  col += sparkle(dp - uSpark.xy, 150.*u, 1.4) * uSpark.z;
  float rr = abs(length(dp - uRing.xy) - uRing.z);
  col += vec3(.75,.82,1.) * exp(-rr/(16.*u)) * uRing.w * .9;
  return col;
}
void main(){
  float P = uPitch;
  // 점 격자: 화면 픽셀 기준 정수 칸 (아래 디더 소멸과 같은 격자)
  vec2 cellF = floor(gl_FragCoord.xy/P);
  vec2 li = floor(gl_FragCoord.xy - cellF*P);
  float o = floor((P - uDot)*.5);
  float dotM = step(o, li.x)*step(li.x, o + uDot - 1.)*step(o, li.y)*step(li.y, o + uDot - 1.);
  vec2 cf = (cellF + .5)*P;
  vec2 csp = vec2(cf.x, uRes.y - cf.y);
  float u = uU;

  vec3 cc = cellCol(csp, P);
  float lum = max(max(cc.r, cc.g), cc.b);
  float bd = bayer4(cellF);
  // 아주 약한 빛(넓게 퍼진 글로)은 켜지 않음: 문턱을 두지 않으면 디더 0 칸만 켜져 규칙적인 점이 화면 전체에 깔림
  float on = step(bd + .01, (lum*2.4 - .1)*1.1);
  vec3 hue = cc/max(lum, 1e-4);
  vec3 col = hue * clamp(lum*1.55, .5, 8.) * on * dotM;
  // 꺼진 점: 아주 옅은 점 격자 (LED 판처럼). 로고 자리 안쪽은 비움
  vec2 so = abs(csp - uShake - uSlot.xy) - uSlot.zw;
  float outSlot = smoothstep(-30.*u, 170.*u, max(so.x, so.y));
  col += vec3(.020,.022,.030) * dotM * (1. - on) * uTrace * outSlot;
  col += hex(5.,5.,8.)*(1. - dotM);

  // 격자 밖에 그대로 두는 것: 앞 장면에서 이어진 별, 글자(B)
  vec2 sp = pix();
  vec2 dp = sp - uShake;
  vec2 sq = dp - uStarC;
  col += sparkle(sq, 46.*u, 1.3) * uStarPt;
  col += vec3(.35,.55,1.) * exp(-abs(sq.y)/(1.4*u)) * exp(-abs(sq.x)/(uRes.x*.3)) * uStarPt * .5;
  col = mix(col, vec3(.84,.84,.86), txAt(sp).b);
  fragColor = vec4(col, 1.);
}`;

  MG.beats = MG.beats || [];
  MG.beats.push({ id: 'E', name: 'Fuse', dur: DUR, gIn: 0.4, fs, setup, text, uniforms, post });
})();
