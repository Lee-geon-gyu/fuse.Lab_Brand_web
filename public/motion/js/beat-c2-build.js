/* 04 BUILD (디더판) — 회색 금속 계기판(MFD) 테두리의 CRT. 빛줄기에서 켜지고, 빌드 로그가 빠르게 흐르다
   신호 간섭(글리치) 뒤 LIVE 화면, 다시 꺼지며 한 줄의 빛 → 다음 장면의 지평선
   원본(상위 js/beat-c2-build.js)과 다른 점
   - LIVE 화면을 1.4초 더 둠 (상태 줄 → 국문 문구 → 점검 목록 순으로 천천히 나타남)
   - 오른쪽 아래 색 사선 다섯 줄이 한 줄씩 그려짐 (앞 끝이 밝게 빛나며 위로 뻗음)
   - 화면 안 글자는 터미널 화면의 일부라 히어로용(?clean=1)에서도 그대로 둠 (&notype=1 일 때만 원본처럼 바꿈) */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, lerp, ease: E, text: T } = MG;
  const HOLD = 1.4; // LIVE 화면을 원본보다 더 두는 시간
  const DUR = 2.8 + HOLD;
  const GL0 = 1.5, GL1 = 1.72; // 신호 간섭 구간
  const ST0 = GL1 + 0.3; // 색 사선이 그려지기 시작하는 시각 (한 줄 0.32초, 0.16초 간격)
  const HIDE_SMALL = false; // 화면 안 작은 글자를 숨기지 않음 (원본은 MG.clean)

  function scr(L) {
    // 화면 비율·모서리는 그대로, 계기판 부품이 들어갈 테두리 여백을 남기도록 약간 작게
    const hw = Math.min(L.W * 0.42, L.H * 0.766), hh = L.H * 0.395;
    return { cx: L.cx, cy: L.cy, hw, hh, x0: L.cx - hw, y0: L.cy - hh };
  }

  function text(c, lt, t, L) {
    const S = scr(L);
    const k = Math.min(S.hh / 470, S.hw / 830); // 화면 안 글자 단위
    const live = lt > GL1 - 0.04;
    const pad = 54 * k;
    const x = S.x0 + pad;
    // 머리 막대 (반전)
    const hb = 34 * k;
    const yb = S.y0 + pad * 0.7;
    c.fillStyle = T.ink(1, 0.5);
    c.fillRect(x, yb, S.hw * 2 - pad * 2, hb);
    T.font(c, 'mono', 500, 17 * k, { track: 2 * k });
    c.globalCompositeOperation = 'destination-out';
    c.fillStyle = 'rgba(0,0,0,1)';
    // 01 Idea 의 프롬프트와 같은 프로젝트
    if (!HIDE_SMALL) c.fillText('fuse.lab  ~/new-project', x + 14 * k, yb + hb * 0.68);
    c.globalCompositeOperation = 'lighter';
    // 줄무늬 색띠 자리 (셰이더가 무지개 띠로 칠함 → R 채널은 큰 글자, 띠는 셰이더)

    if (!live) {
      const lines = [
        ['$ fuse build --target web', 0],
        ['  resolving brief ............... ok', 1],
        ['  compiling design tokens ....... ok', 1],
        ['  bundling interface ............ ok', 1],
        ['  optimizing assets ............. ok', 1],
        ['  running tests   ', 2],
        ['  ✓ 128 passed · 0 failed · 0.41s', 1],
        ['$ fuse ship --env production', 0],
        ['  deploying       ', 3],
      ];
      T.font(c, 'mono', 400, 33 * k, { track: 0.5 * k });
      const lh = 56 * k;
      const y0 = yb + hb + 78 * k;
      lines.forEach(([s, kind], i) => {
        const t0 = 0.22 + i * 0.13;
        const p = range(lt, t0, t0 + (kind === 0 ? 0.16 : 0.08));
        if (p <= 0) return;
        const yy = y0 + i * lh;
        const xl = x;
        c.fillStyle = T.ink(1, kind === 0 ? 1 : 0.78);
        const shownS = s.slice(0, Math.ceil(s.length * p));
        if (HIDE_SMALL) {
          // clean: 작은 로그 글자 대신 낱말 자리를 막대로 (로그가 쌓이는 리듬만 남김)
          let off = 0;
          shownS.split(/(\s+)/).forEach((wd) => {
            const ww = c.measureText(wd).width;
            if (wd.trim() && !/^\.+$/.test(wd)) c.fillRect(xl + off, yy - 22 * k, ww, 18 * k);
            off += ww;
          });
        } else c.fillText(shownS, xl, yy);
        if (kind >= 2) {
          const bp = kind === 2 ? range(lt, t0, t0 + 0.12) : range(lt, t0, t0 + 0.22);
          const n = 13;
          const bw = 19 * k, gap = 5 * k;
          const bx = xl + c.measureText(s).width + 8 * k;
            for (let j = 0; j < n; j++) {
            c.fillStyle = T.ink(1, j / n < bp ? 0.95 : 0.2);
            c.fillRect(bx + j * (bw + gap), yy - 26 * k, bw, 29 * k);
          }
          c.fillStyle = T.ink(1, 0.9);
          if (!HIDE_SMALL) c.fillText(' ' + Math.round(bp * 100) + '%', bx + n * (bw + gap) + 2 * k, yy);
        }
      });
      // 커서
      const cy = y0 + Math.min(lines.length, Math.floor(range(lt, 0.22, 0.22 + lines.length * 0.13) * lines.length)) * lh;
      if (Math.floor(lt * 6) % 2 === 0) {
        c.fillStyle = T.ink(1, 0.9);
        c.fillRect(x, cy - 28 * k, 18 * k, 34 * k);
      }
      // 빌드 단계 그래프: 로그가 끝날 때마다 단계 상자가 켜지고, 신호 점이 다음 단계로 이동
      const stages = [['BRIEF', 1], ['TOKENS', 2], ['UI', 3], ['ASSETS', 4], ['TESTS', 5], ['SHIP', 8]];
      const gy = S.y0 + S.hh * 2 * 0.7, bw2 = 150 * k, bh2 = 46 * k, gap2 = 34 * k;
      T.font(c, 'mono', 500, 18 * k, { track: 1.5 * k });
      let lastDone = -1;
      stages.forEach(([name, li], i) => {
        const done = lt > 0.22 + li * 0.13 + 0.1;
        if (done) lastDone = i;
        const bx2 = x + i * (bw2 + gap2);
        if (done) { c.fillStyle = T.ink(1, 0.22); c.fillRect(bx2, gy, bw2, bh2); }
        c.strokeStyle = T.ink(1, done ? 0.9 : 0.3);
        c.lineWidth = Math.max(1, 2 * k);
        c.strokeRect(bx2, gy, bw2, bh2);
        c.fillStyle = T.ink(1, done ? 0.95 : 0.35);
        if (!HIDE_SMALL) {
          c.fillText(name, bx2 + 14 * k, gy + 30 * k);
          c.fillText(String(i + 1).padStart(2, '0'), bx2 + bw2 - 34 * k, gy + 30 * k);
        } else c.fillRect(bx2 + 14 * k, gy + bh2 / 2 - 2 * k, (bw2 - 28 * k) * (done ? 1 : 0.35), 4 * k);
        if (i < stages.length - 1) {
          c.strokeStyle = T.ink(1, done ? 0.7 : 0.25);
          c.beginPath(); c.moveTo(bx2 + bw2, gy + bh2 / 2); c.lineTo(bx2 + bw2 + gap2, gy + bh2 / 2); c.stroke();
        }
      });
      if (lastDone >= 0 && lastDone < stages.length - 1) {
        const f = MG.fract(lt * 3);
        const sx = x + lastDone * (bw2 + gap2) + bw2 + f * gap2;
        c.fillStyle = T.ink(1, 1);
        c.fillRect(sx - 4 * k, gy + bh2 / 2 - 4 * k, 8 * k, 8 * k);
      }
      // 오른쪽: 로그가 끝날 때마다 만들어지는 페이지 (brief → 틀, tokens → 색 면, interface → 카드, assets → 이미지)
      const px = x + 1130 * k, pw = 2 * S.hw - pad * 2 - 1130 * k, py = y0 - 46 * k, ph = 470 * k;
      const stepAt = (li) => tw(lt, 0.22 + li * 0.13 + 0.06, 0.22 + li * 0.13 + 0.16, E.out);
      const s1 = stepAt(1), s2 = stepAt(2), s3 = stepAt(3), s4 = stepAt(4), s6 = stepAt(6);
      const lw = Math.max(1, 2 * k);
      c.lineWidth = lw;
      c.strokeStyle = T.ink(1, 0.7 * s1);
      c.strokeRect(px, py, pw * s1, ph);
      c.fillStyle = T.ink(1, 0.45 * s1);
      c.fillRect(px, py, pw * s1, 26 * k);
      [0, 1, 2].forEach((d) => { c.fillStyle = T.ink(1, 0.9 * s1); c.fillRect(px + pw - (22 + d * 16) * k, py + 9 * k, 8 * k, 8 * k); });
      const ix = px + 18 * k, iw = pw - 36 * k;
      // 히어로 면
      const hy = py + 44 * k, hh2 = 170 * k;
      c.fillStyle = T.ink(1, 0.32 * s2);
      c.fillRect(ix, hy, iw * s2, hh2);
      c.fillStyle = T.ink(1, 0.95 * s2);
      c.fillRect(ix + 20 * k, hy + 34 * k, 180 * k * s2, 20 * k);
      c.fillRect(ix + 20 * k, hy + 64 * k, 120 * k * s2, 20 * k);
      c.fillStyle = T.ink(1, 0.6 * s2);
      c.fillRect(ix + 20 * k, hy + 118 * k, 70 * k * s2, 26 * k);
      // 카드 3장
      const cy0 = hy + hh2 + 22 * k, cw = (iw - 2 * 16 * k) / 3, chh = 150 * k;
      for (let q = 0; q < 3; q++) {
        const cp = clamp(s3 * 1.6 - q * 0.3);
        const cx2 = ix + q * (cw + 16 * k);
        c.strokeStyle = T.ink(1, 0.75 * cp);
        c.strokeRect(cx2, cy0, cw, chh * cp);
        c.fillStyle = T.ink(1, 0.55 * cp);
        c.fillRect(cx2 + 12 * k, cy0 + chh * 0.62, (cw - 24 * k) * cp, 10 * k);
        c.fillRect(cx2 + 12 * k, cy0 + chh * 0.62 + 20 * k, (cw - 60 * k) * cp, 10 * k);
        // 이미지 자리 (assets)
        const ia = clamp(s4 * 1.6 - q * 0.3);
        if (ia > 0) {
          const ih = chh * 0.48;
          c.strokeStyle = T.ink(1, 0.6 * ia);
          c.beginPath();
          c.moveTo(cx2 + 12 * k, cy0 + 12 * k); c.lineTo(cx2 + cw - 12 * k, cy0 + ih);
          c.moveTo(cx2 + cw - 12 * k, cy0 + 12 * k); c.lineTo(cx2 + 12 * k, cy0 + ih);
          c.stroke();
        }
      }
      // 테스트 통과 표시
      if (s6 > 0) {
        c.strokeStyle = T.ink(1, s6);
        c.lineWidth = Math.max(1, 4 * k);
        const tx0 = px + pw - 70 * k, ty0 = py + ph - 40 * k;
        c.beginPath(); c.moveTo(tx0, ty0); c.lineTo(tx0 + 16 * k * s6, ty0 + 16 * k * s6);
        if (s6 > 0.5) c.lineTo(tx0 + 16 * k + 32 * k * (s6 - 0.5) * 2, ty0 + 16 * k - 32 * k * (s6 - 0.5) * 2);
        c.stroke();
      }
    } else if (MG.noType) {
      // 큰 글자까지 뺀 판의 LIVE: 큰 상태 표시등(R) + 점검 칸 네 개(G)
      const p = tw(lt, GL1 - 0.04, GL1 + 0.22, E.out);
      const cx2 = x + 230 * k, cy2 = S.cy - 20 * k;
      const pulse = 0.85 + 0.15 * Math.cos((lt - GL1) * 9);
      c.fillStyle = T.ink(0, 1);
      c.beginPath(); c.arc(cx2, cy2, 120 * k * E.backOut(p, 1.6) * pulse, 0, Math.PI * 2); c.fill();
      c.strokeStyle = T.ink(1, 0.7 * p);
      c.lineWidth = Math.max(1, 3 * k);
      c.beginPath(); c.arc(cx2, cy2, 170 * k * E.out(p), 0, Math.PI * 2); c.stroke();
      for (let i = 0; i < 4; i++) {
        const q = tw(lt, GL1 + 0.08 + i * 0.05, GL1 + 0.2 + i * 0.05, E.lin);
        const bx3 = x + 1130 * k, by3 = S.y0 + pad * 0.7 + 34 * k + 50 * k + i * 44 * k;
        c.strokeStyle = T.ink(1, 0.85);
        c.lineWidth = Math.max(1, 2 * k);
        c.strokeRect(bx3, by3, 26 * k, 26 * k);
        c.fillStyle = T.ink(1, 0.9 * q);
        c.fillRect(bx3 + 6 * k, by3 + 6 * k, 14 * k, 14 * k);
        c.fillStyle = T.ink(1, 0.5 * q);
        c.fillRect(bx3 + 42 * k, by3 + 9 * k, (90 + i * 23 % 50) * k * q, 8 * k);
      }
    } else {
      // LIVE 화면: 큰 글자(R) + 상태 줄(G)
      const p = tw(lt, GL1 - 0.04, GL1 + 0.22, E.out);
      T.font(c, 'mono', 500, 250 * k, { track: -6 * k });
      c.fillStyle = T.ink(0, 1);
      const yy = S.cy + 70 * k;
      c.save();
      c.beginPath();
      c.rect(S.x0, yy - 230 * k, S.hw * 2, 260 * k);
      c.clip();
      c.fillText('LIVE', x + 30 * k, yy + (1 - p) * 240 * k);
      c.restore();
      if (Math.floor(lt * 5) % 2 === 0) {
        c.beginPath();
        c.arc(x + 30 * k + c.measureText('LIVE').width + 70 * k, yy - 82 * k, 26 * k * p, 0, Math.PI * 2);
        c.fillStyle = T.ink(0, 1);
        c.fill();
      }
      if (!HIDE_SMALL) {
      T.font(c, 'mono', 400, 24 * k, { track: 1.5 * k });
      c.fillStyle = T.ink(1, 0.85);
      c.fillText(T.decode('production  ·  128/128 tests passed', tw(lt, GL1 + 0.1, GL1 + 0.55, E.lin), 7, t), x + 34 * k, yy + 86 * k);
      T.font(c, 'kr', 500, 30 * k, { track: -0.3 * k });
      // 국문 문구: 왼쪽부터 드러남 (한 번에 읽히도록 천천히)
      const kp = tw(lt, GL1 + 0.35, GL1 + 0.8, E.out);
      const kw = c.measureText(MG.ov('build.kr', '실제로 작동하는 서비스로')).width;
      c.save();
      c.beginPath();
      c.rect(x + 34 * k - 4, yy + 100 * k, (kw + 8) * kp, 52 * k);
      c.clip();
      c.fillStyle = T.ink(1, 1);
      c.fillText(MG.ov('build.kr', '실제로 작동하는 서비스로'), x + 34 * k, yy + 138 * k);
      c.restore();
      T.font(c, 'mono', 400, 20 * k, { track: 1.5 * k });
      ['✓ FRONT', '✓ ADMIN', '✓ SSL', '✓ MONITOR'].forEach((l, i) => {
        const q = tw(lt, GL1 + 0.55 + i * 0.12, GL1 + 0.67 + i * 0.12, E.lin);
        c.fillStyle = T.ink(1, 0.85 * q);
        c.fillText(l, x + 1130 * k, S.y0 + pad * 0.7 + 34 * k + 70 * k + i * 34 * k);
      });
      c.fillStyle = T.ink(1, 0.6);
      c.fillText('UPTIME 00:00:' + String(Math.floor((lt - GL1) * 20)).padStart(2, '0'), x + 1130 * k, S.y0 + pad * 0.7 + 34 * k + 230 * k);
      }
    }
    if (!HIDE_SMALL) chrome(c, lt, t, L);
  }

  // 베젤 위쪽 가운데 각인 글자 (화면 밖 G 채널, 셰이더가 파인 글자로 처리)
  function chrome(c, lt, t, L) {
    const S = scr(L);
    const k = Math.min(S.hh / 470, S.hw / 830);
    c.textAlign = 'center';
    T.font(c, 'display', 700, Math.max(8, 13 * k), { track: 3 * k });
    c.fillStyle = T.ink(1, 1);
    c.fillText('fuse.lab', S.cx, S.y0 - 84 * L.u + 5 * L.u);
    c.textAlign = 'left';
  }

  function uniforms(lt, t, L) {
    const S = scr(L);
    const open = tw(lt, 0.03, 0.26, E.out);
    const close = E.in(range(lt, 2.3 + HOLD, 2.56 + HOLD));
    return {
      uScr: [S.cx, S.cy, S.hw, S.hh],
      uV: Math.max(0.0, open * (1 - close)),
      uBez: tw(lt, 0.0, 0.22, E.soft) * (1 - tw(lt, 2.4 + HOLD, 2.66 + HOLD, E.soft)),
      uFlashOn: Math.exp(-Math.max(0, lt - 0.05) * 48) * (lt > 0.03 ? 1 : 0),
      uTxA: tw(lt, 0.17, 0.27, E.lin),
      uLineW: lerp(lerp(1, 0, tw(lt, 0.0, 0.2, E.out)), 1, tw(lt, 2.5 + HOLD, 2.74 + HOLD, E.out)),
      uLineK: (lt < 0.26 ? 1 - tw(lt, 0.1, 0.26, E.lin) : 0) + tw(lt, 2.42 + HOLD, 2.6 + HOLD, E.out),
      uLive: lt > GL1 - 0.04 ? 1 : 0,
      uStripeT: Math.max(0, lt - ST0),
      uLed: lt > 0.26 && lt < 2.32 + HOLD ? 1 : 0,
    };
  }

  function post(lt) {
    const g = lt > GL0 && lt < GL1 ? 0.55 + 0.45 * Math.sin(range(lt, GL0, GL1) * Math.PI) : 0;
    return { bloomK: 0.85, thresh: 0.6, ca: 0.8, vig: 0.35, glitch: g, hal: 0.5, crt: 0.0 };
  }

  const fs = `
uniform vec4 uScr;
uniform float uV, uBez, uFlashOn, uLineW, uLineK, uLive, uStripeT, uLed, uTxA;
float win(float x, float a, float b){ return smoothstep(a - .8, a + .8, x)*smoothstep(b + .8, b - .8, x); }
float rbox(vec2 p, vec2 b, float r){ vec2 d = abs(p) - b + r; return length(max(d, 0.)) + min(max(d.x, d.y), 0.) - r; }
float sdHex(vec2 p, float r){ p = abs(p); return max(dot(p, vec2(.866, .5)), p.y) - r; }
void main(){
  vec2 dp = pix();
  float u = uU;
  vec2 q = (dp - uScr.xy)/uScr.zw;
  // 둥근 사각 화면 + 볼록 유리
  float rr = .16;
  vec2 a = abs(q) - (1. - rr);
  float sd = length(max(a, 0.)) + min(max(a.x, a.y), 0.) - rr;
  float aa = 2.5/uScr.w;
  float inScr = smoothstep(aa, -aa, sd);
  vec2 qb = q * (1. + .075*dot(q,q));
  vec2 cp = uScr.xy + qb*uScr.zw;
  // 세로로 열리고 닫힘
  float vs = max(uV, .002);
  vec2 sp = vec2(cp.x, uScr.y + (cp.y - uScr.y)/vs);
  float band = step(abs(sp.y - uScr.y), uScr.w*1.02);
  vec4 tx = txAt(sp) * band * vec4(uTxA, uTxA, 1., 1.);

  // 베젤: 회색 분체도장 금속 계기판(MFD). 왼쪽 위 조명
  // 화면 가장자리에서 바깥으로: 고무 패킹 → 안쪽 모따기 → 액자 턱 → 작은 단 → 판
  vec2 nq = dp/uRes;
  vec2 gsd = vec2(dFdx(sd), -dFdy(sd));
  float sdp = sd/max(length(gsd), 1e-6)/u;          // 화면 가장자리까지 거리 (1080 기준 px)
  vec2 odir = gsd/max(length(gsd), 1e-6);          // 바깥 방향
  float chamf = win(sdp, 5., 17.);                  // 화면 쪽으로 기운 안쪽 모따기
  float stepD = win(sdp, 44., 50.);                 // 판으로 내려가는 작은 단
  float slope = .7*chamf - .55*stepD;
  // 분체도장 결: 오렌지 껍질 같은 미세 요철 → 법선 흔들기
  vec2 pk = dp/(2.4*u);
  vec2 peel = vec2(vnoise(pk + 3.1) - .5, vnoise(pk + 8.7) - .5)*.18;
  vec3 n = normalize(vec3(-slope*odir + peel*(1. - chamf), 1.));
  vec3 Lg = normalize(vec3(-.45, -.65, .62));
  float dif = sat(dot(n, Lg));
  float spec = pow(sat(dot(reflect(-Lg, n), vec3(0., 0., 1.))), 22.);
  // 재질: 판(밝은 회색) · 액자(조금 어두운 흑연색) · 패킹(검정 고무)
  float ring = smoothstep(16., 18., sdp)*smoothstep(50., 48., sdp);
  float gasket = smoothstep(5.5, 4.5, sdp);
  vec3 alb = mix(hex(92.,95.,99.), hex(64.,66.,70.), ring);
  alb = mix(alb, hex(14.,14.,15.), gasket);
  float mott = .93 + .1*vnoise(dp/(1.3*u)) + .07*(fbm(dp/(34.*u)) - .5);
  alb *= mott;
  vec3 bez = alb*(.16 + 1.05*dif)/(.16 + 1.05*.62);
  bez += vec3(.9,.92,.95)*spec*(.10 + .25*chamf + .3*stepD);
  // 판 전체 조명: 왼쪽 위가 밝고 오른쪽 아래로 어두워짐
  bez *= 1.18 - .5*(nq.x*.45 + nq.y*.75);
  // 모서리 닳음(밝은 점) · 먼지 · 긁힘
  float wear = (win(sdp, 16., 18.5) + win(sdp, 43.5, 45.5))*step(.55, vnoise(dp/(3.*u)));
  bez += vec3(.07)*wear*hash12(floor(dp/(1.2*u)));
  bez += vec3(.05)*step(.9975, hash12(floor(dp/(1.6*u))))*(1. - gasket);
  // 화면 빛이 안쪽 모따기에 비침
  bez += vec3(.42,1.,.55)*.06*exp(-max(sdp - 4., 0.)/9.)*(1. - gasket*.7)*step(.0005, uV)*sat(uV*1.5);

  // 하드웨어: 화면 가장자리에서 일정 거리 (1080 기준 px)
  float eT = uScr.y - uScr.w, eB = uScr.y + uScr.w, eL = uScr.x - uScr.z, eR = uScr.x + uScr.z;
  float rowT = eT - 84.*u, rowB = eB + 84.*u, colL = eL - 104.*u, colR = eR + 104.*u;
  float bs = u;

  // 무지 소프트키 버튼(MFD): 위·아래 6개, 좌우 5개 (글자 없음)
  for(int i=0;i<22;i++){
    vec2 c0; vec2 hs;
    if(i < 6){ c0 = vec2(uScr.x + (float(i) - 2.5)*132.*u, rowT); hs = vec2(21., 13.)*u; }
    else if(i < 12){ c0 = vec2(uScr.x + (float(i - 6) - 2.5)*132.*u, rowB); hs = vec2(21., 13.)*u; }
    else if(i < 17){ c0 = vec2(colL, uScr.y + (float(i - 12) - 2.)*118.*u); hs = vec2(15., 22.)*u; }
    else { c0 = vec2(colR, uScr.y + (float(i - 17) - 2.)*118.*u); hs = vec2(15., 22.)*u; }
    vec2 bp = dp - c0;
    float bd = rbox(bp, hs, 3.5*u);
    // 판에 파인 사각 홈 → 홈 바닥 그림자 → 버튼 모자
    float hole = rbox(bp, hs + 4.*u, 5.*u);
    float inHole = smoothstep(.8, -.8, hole);
    bez = mix(bez, bez*.42, inHole);
    bez += vec3(.05)*smoothstep(1.4*u, 0., abs(hole))*sat(dot(normalize(bp + 1e-4), normalize(vec2(.45, .65))));   // 홈 아래·오른쪽 턱이 빛 받음
    float shd = smoothstep(3.5*u, 0., rbox(bp - vec2(2., 3.)*u, hs, 3.5*u))*inHole;
    bez *= 1. - .35*shd;
    float cap = smoothstep(.8, -.8, bd);
    float edge = smoothstep(-3.5*u, -.4*u, bd);
    vec2 en = normalize(bp/hs + 1e-5);
    float lit = sat(dot(-en, normalize(vec2(-.45, -.65)))*.8 + .5);
    vec3 capc = hex(70.,73.,78.)*mott*(.95 + .75*edge*(lit - .45));
    capc += vec3(.03)*smoothstep(0., -hs.y, bp.y)*(1. - edge);
    // 모자 가운데 짧은 각인 선 (글자 대신)
    vec2 tq = i < 12 ? bp : bp.yx;
    capc *= 1. - .45*smoothstep(1.*u, .3*u, abs(tq.y))*step(abs(tq.x), (i < 12 ? hs.x : hs.y)*.42)*(1. - edge);
    bez = mix(bez, capc, cap);
  }

  // 좌우 여백 위쪽은 시소 스위치, 아래쪽은 돌림 손잡이 (화면 위 표시와 겹치지 않게 모서리를 비움)
  for(int i=0;i<4;i++){
    float sx = i - (i/2)*2 == 0 ? -1. : 1.;
    float sy = i < 2 ? -1. : 1.;
    vec2 c0 = vec2(sx < 0. ? colL : colR, uScr.y + sy*(uScr.w - 34.*u));
    vec2 kp = dp - c0;
    float r = length(kp);
    if(i < 2){
      // 시소 스위치: 둥근 사각 홈 + 가운데가 접힌 모자 (위쪽이 눌림)
      vec2 hs = vec2(13., 26.)*u;
      float hole = rbox(kp, hs + 4.*u, 6.*u);
      bez = mix(bez, bez*.4, smoothstep(.8, -.8, hole));
      bez += vec3(.05)*smoothstep(1.4*u, 0., abs(hole))*sat(dot(normalize(kp + 1e-4), normalize(vec2(.45, .65))));
      float bd = rbox(kp, hs, 5.*u);
      float cap = smoothstep(.8, -.8, bd);
      float half_ = smoothstep(-1.*u, 1.*u, kp.y);
      vec3 cc = hex(58.,60.,64.)*mott*mix(.75, 1.15, half_);
      cc *= 1. - .5*smoothstep(1.2*u, 0., abs(kp.y));
      cc += vec3(.06)*smoothstep(-3.*u, -.5*u, bd)*sat(-kp.x/hs.x*.8 + .2);
      bez = mix(bez, cc, cap);
    } else {
      // 손잡이 둘레 눈금 (270°, 11칸, 양 끝은 길게)
      float ta = atan(kp.x, -kp.y);
      float tdist = abs(fract((ta + 2.356)/.4712 + .5) - .5)*.4712*r;
      float tidx = floor((ta + 2.356)/.4712 + .5);
      float tlen = (tidx < .5 || tidx > 9.5) ? 37. : 33.;
      float tick = smoothstep(1.3*u, .5*u, tdist)*step(abs(ta), 2.40)*smoothstep(28.*u, 29.*u, r)*smoothstep(tlen*u + .8, tlen*u - .8, r);
      bez = mix(bez, hex(150.,153.,158.)*mott, tick*.85);
      float shd = smoothstep(30.*u, 20.*u, length(kp - vec2(4., 5.)*u))*smoothstep(22.*u, 24.*u, r);
      bez *= 1. - .45*shd;
      float body = smoothstep(24.*u, 23.*u, r);
      float ang = atan(kp.y, kp.x + 1e-5);
      float knurl = (.5 + .5*cos(ang*54.))*smoothstep(18.*u, 21.*u, r);
      float lit = sat(dot(-kp/max(r, 1e-3), normalize(vec2(-.45, -.65)))*.5 + .5);
      vec3 kc = hex(42.,43.,46.)*(.7 + .6*lit*smoothstep(17.*u, 23.*u, r) - .28*knurl);
      // 윗면: 작은 오목 + 흰 표시 선
      kc += vec3(.045)*smoothstep(16.*u, 3.*u, length(kp + vec2(4., 5.)*u))*(1. - knurl);
      vec2 ind = rot(sx < 0. ? -.9 : .6)*kp;
      kc = mix(kc, hex(215.,217.,220.), smoothstep(1.4*u, .6*u, abs(ind.x))*step(ind.y, -5.*u)*step(-16.*u, ind.y));
      bez = mix(bez, kc, body);
    }
  }

  // 나사 4개 (판의 바깥 모서리): 접시머리 + 육각 홈
  for(int i=0;i<4;i++){
    float sx = i - (i/2)*2 == 0 ? -1. : 1.;
    float sy = i < 2 ? -1. : 1.;
    vec2 c0 = vec2(uScr.x + sx*(uScr.z + 122.*u), uScr.y + sy*(uScr.w + 86.*u));
    vec2 sp2 = dp - c0;
    float r = length(sp2);
    bez *= 1. - .5*smoothstep(11.*u, 10.*u, r)*smoothstep(7.6*u, 8.4*u, r);
    float head = smoothstep(8.3*u, 7.6*u, r);
    float hl = sat(dot(-sp2/(8.*u), vec2(-.55, -.8)));
    vec3 hc = hex(118.,121.,126.)*(.55 + .7*hl*hl + .15*(1. - r/(8.3*u)));
    float hx = sdHex(rot(.4 + float(i)*.7)*sp2, 2.9*u);
    hc *= mix(1., .16, smoothstep(.6, -.6, hx));
    bez = mix(bez, hc, head);
  }

  // 판 이음매: 위·아래 여백 바깥쪽의 가는 홈 선
  float seam = smoothstep(1.2*u, .3*u, abs(dp.y - (eT - 112.*u))) + smoothstep(1.2*u, .3*u, abs(dp.y - (eB + 112.*u)));
  bez *= 1. - .5*seam;
  bez += vec3(.04)*(smoothstep(1.2*u, .3*u, abs(dp.y - (eT - 110.5*u))) + smoothstep(1.2*u, .3*u, abs(dp.y - (eB + 113.5*u))));

  // 위 가운데 파인 글자
  float outScr = 1. - smoothstep(-aa, aa, -sd);
  float bt = txAt(dp).g * outScr;
  float btS = txAt(dp - vec2(0., 1.2*u)).g * outScr;
  bez *= 1. - .55*bt;
  bez += vec3(.06)*max(btS - bt, 0.);

  // 화면 바탕 · 인광 · 주사선 · 마스크
  vec3 phos = vec3(.42, 1., .55);
  vec3 scrc = hex(5.,16.,10.) * (1. + .5*exp(-dot(qb,qb)*1.2));
  float rollBar = exp(-pow(fract(cp.y/uRes.y*.6 - uT*.45) - .5, 2.)/.004) * .05;
  scrc += phos * rollBar;
  // 줄무늬 색띠 (LIVE 화면 아래, C64 포스터의 대각 줄무늬 색): 한 줄씩 왼쪽 아래에서 오른쪽 위로 그려짐
  if(uLive > .5){
    vec2 sq2 = (cp - uScr.xy)/uScr.w;
    float diag = sq2.x*.62 + sq2.y;
    float si = floor((diag - .56)/.1);
    if(si > -.5 && si < 4.5 && sq2.x > .15){
      float pr = sat((uStripeT - si*.16)/.32);
      pr = 1. - (1. - pr)*(1. - pr)*(1. - pr);
      // 끝점: 볼록 유리 왜곡으로 화면 가장자리의 좌표가 바깥으로 1.08~1.15배 늘어나므로 넉넉히 1.3배 + 여유
      // (화면 밖은 유리 테두리가 가림). 다 그려지면 자르지 않음
      float front = pr > .999 ? 1e3 : mix(.15, uScr.z/uScr.w*1.3 + .2, pr);
      float vis = step(sq2.x, front)*step(.001, pr);
      vec3 sc = si < .5 ? hex(240.,120.,30.) : si < 1.5 ? hex(245.,200.,40.) : si < 2.5 ? hex(120.,200.,70.) : si < 3.5 ? hex(230.,60.,70.) : hex(60.,120.,230.);
      scrc = mix(scrc, sc*.9, vis);
      // 그리는 앞 끝이 밝게 빛남 (다 그려지면 사라짐)
      scrc += mix(sc, vec3(1.), .5)*1.4*exp(-max(front - sq2.x, 0.)*60.)*vis*(1. - step(.999, pr));
    }
  }
  vec3 sc = scrc + phos * tx.g * 1.25 + phos * tx.r * 1.9;
  float scan = (.78 + .22*sin(cp.y*PI/(1.6*u))) * (1. - .05*mod(floor(cp.y/(1.6*u)) + floor(uT*30.), 2.));
  sc *= scan;
  float tri = mod(floor(dp.x/(1.*max(u,.5))), 3.);
  sc *= vec3(tri==0.?1.08:.94, tri==1.?1.08:.94, tri==2.?1.08:.94);
  sc *= smoothstep(1.55, .35, length(qb));
  sc += vec3(.45,1.,.6) * uFlashOn * band * .5;
  // 유리 반사: 대각 하이라이트 + 창문 모양 흐린 빛
  float refl = smoothstep(.22, 0., abs(q.x*.55 + q.y + .75)) * .028 + smoothstep(.45, 0., length((q - vec2(-.6, -.66))*vec2(1., 1.8))) * .04;
  refl *= .6 + .9*fbm(dp/(28.*u));
  sc += vec3(.9, .95, 1.) * refl;
  sc += vec3(.7) * step(.9988, hash12(floor(dp/(1.5*u)))) * .08;
  sc *= band * step(.0005, uV);

  vec3 glassOff = hex(7.,9.,8.) + vec3(.9,.95,1.)*refl;
  vec3 inside = glassOff*(1. - band*step(.0005, uV)) + sc;
  vec3 col = mix(bez, inside, inScr) * uBez;
  // 전원 표시등 (아래 여백, 오른쪽 손잡이 안쪽): 금속 테 + 렌즈
  vec2 lp = vec2(uScr.x + 2.5*132.*u + 74.*u, rowB);
  float lr = length(dp - lp);
  col = mix(col, hex(130.,133.,138.)*uBez, smoothstep(5.6*bs, 5.*bs, lr)*smoothstep(3.4*bs, 4.*bs, lr));
  float led = exp(-lr/(2.4*u))*.8 + smoothstep(3.4*bs, 2.8*bs, lr);
  col += mix(vec3(1.,.35,.05), vec3(.3,1.,.45), uLed) * led * 1.3 * uBez;
  // 켜짐·꺼짐 빛줄기 (앞뒤 장면과 같은 모양)
  float dy = abs(dp.y - uScr.y);
  float wl = mix(uScr.z, uRes.x*.6, uLineW);
  float lx = smoothstep(wl, wl*.92, abs(dp.x - uScr.x));
  col += (vec3(1.)*exp(-dy/(1.3*u))*1.6 + vec3(.5,.65,1.)*exp(-dy/(8.*u))*.25) * uLineK * lx;
  // HUD
  col = mix(col, vec3(.82), txAt(dp).b);
  fragColor = vec4(col, 1.);
}`;

  MG.beats = MG.beats || [];
  MG.beats.push({ id: 'C2', name: 'Build', dur: DUR, gIn: 0.45, hits: [{ at: GL1 - 0.04, amp: 4 }], fs, text, uniforms, post });
})();
