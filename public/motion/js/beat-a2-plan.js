/* 02 PLAN (디더판) — 종이 위 세로로 긴 굵은 글자 PLAN, 오른쪽 번짐을 04 Develop 과 같은 방식으로 표현
   번짐 = 가로 띠마다 글자 앞 모서리를 늘린 잔상. 길이를 4단(1 · .7 · .46 · .24)으로 나누고 4×4 디더로 찍음
   띠 단위로 출렁여서 글자도 가로로 썰린 듯 어긋남. 원본은 상위 js/beat-a2-plan.js */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, lerp, ease: E, text: T } = MG;
  const DUR = 2.0;
  const WORD = 'PLAN';

  function text(c, lt, t, L) {
    const u = L.uc, X = L.Xc, Y = L.Yc;
    const fade = 1 - tw(lt, 1.97, 2.0, E.lin);
    // R: 세로로 긴 글자 (글자마다 아래에서 늘어나며 등장)
    const size = 560 * u, sy = 1.85;
    T.font(c, 'display', 900, size, { stretch: 'ultra-condensed', track: -10 * u });
    let x = X(104);
    const base = Y(965);
    if (MG.noType) {
      // 큰 글자까지 뺀 판: 같은 높이·같은 등장/퇴장의 세로 막대 리듬 (РИТМ 포스터의 글자 리듬만 남김)
      const ws = [70, 150, 44, 190, 96, 40, 160, 66, 120], hs = [1, 0.82, 1, 0.9, 1, 0.68, 1, 0.86, 0.95];
      const fullH = 745 * u;
      ws.forEach((w0, i) => {
        const p = E.out(range(lt, 0.02 + i * 0.03, 0.44 + i * 0.03));
        const q = E.in(range(lt, 1.66 + i * 0.026, 1.86 + i * 0.024));
        const h = fullH * hs[i] * lerp(0.06, 1, p) * (1 - q);
        if (p > 0 && q < 1) {
          c.fillStyle = T.ink(0, fade);
          c.fillRect(x, base - h, w0 * u, h);
        }
        x += (w0 + 28) * u;
      });
    }
    for (let i = 0; i < (MG.noType ? 0 : WORD.length); i++) {
      const ch = WORD[i];
      const w = c.measureText(ch).width;
      const p = E.out(range(lt, 0.02 + i * 0.045, 0.44 + i * 0.045));
      // 나갈 때: 들어올 때의 반대로 기준선 쪽으로 접힘 (다음 장면 패널이 아래에서 열리는 방향과 이어짐)
      const q = E.in(range(lt, 1.66 + i * 0.05, 1.86 + i * 0.045));
      if (p > 0 && q < 1) {
        c.save();
        c.translate(x, base);
        c.scale(1, sy * lerp(0.06, 1, p) * (1 - q));
        c.fillStyle = T.ink(0, fade);
        c.fillText(ch, 0, 0);
        c.restore();
      }
      x += w - 10 * u;
    }
    // G: 오른쪽 편집 정보 단 (먹색)
    const ip = tw(lt, 0.38, 0.85, E.lin) * (1 - tw(lt, 1.7, 1.86, E.lin));
    if (ip > 0) {
      const x0 = X(1352);
      T.font(c, 'display', 800, 64 * u, { track: -2 * u });
      c.fillStyle = T.ink(1, ip);
      c.textAlign = 'right';
      if (!MG.noType) ['D-30', 'D-14', 'D-0'].forEach((n, i) => c.fillText(T.decode(n, clamp(ip * 1.6 - i * 0.2), 30 + i, t), X(1816), Y(196 + i * 62)));
      c.textAlign = 'left';
      T.font(c, 'mono', 500, 13 * u, { track: 2 * u });
      // 01 Idea 의 질문(무엇을·누구를·언제)에 답하는 체크리스트: 칸이 차례로 채워짐
      c.lineWidth = Math.max(1, 1.2 * u);
      if (!MG.clean) ['SCOPE', 'USERS', 'FLOW', 'SCHEDULE'].forEach((l, i) => {
        const q = clamp(ip * 1.5 - i * 0.12);
        const done = tw(lt, 0.62 + i * 0.12, 0.7 + i * 0.12, E.lin) * (1 - tw(lt, 1.7, 1.86, E.lin));
        const by = Y(452 + i * 30) - 10 * u;
        c.strokeStyle = T.ink(1, q);
        c.strokeRect(x0 + 0.5, by + 0.5, 10 * u, 10 * u);
        c.fillStyle = T.ink(1, done);
        c.fillRect(x0 + 2.5 * u, by + 2.5 * u, 5 * u + 0.5, 5 * u + 0.5);
        c.fillStyle = T.ink(1, q);
        c.fillText(T.decode(l, q, 40 + i, t), x0 + 22 * u, Y(452 + i * 30));
      });
      T.font(c, 'kr', 500, 22 * u, { track: -0.3 * u });
      c.fillStyle = T.ink(1, ip);
      if (!MG.clean) {
        c.fillText('흩어진 생각을', x0, Y(620));
        c.fillText('한 장의 계획으로', x0, Y(650));
      }
      // 괘선
      c.fillStyle = T.ink(1, ip);
      c.fillRect(x0, Y(410), (X(1816) - x0) * E.out(ip), Math.max(1, 1.4 * u));
      // 인쇄 색 막대 + 맞춤 표적 (아래 여백)
      const sw = 14 * u;
      [1, 0.75, 0.5, 0.25].forEach((v, i) => { c.fillStyle = T.ink(1, v * ip); c.fillRect(x0 + i * (sw + 3 * u), Y(880), sw, sw); });
      c.strokeStyle = T.ink(1, 0.9 * ip);
      c.lineWidth = Math.max(1, 1 * u);
      const rx = X(1790), ry = Y(887);
      c.beginPath(); c.arc(rx, ry, 9 * u, 0, Math.PI * 2); c.moveTo(rx - 15 * u, ry); c.lineTo(rx + 15 * u, ry); c.moveTo(rx, ry - 15 * u); c.lineTo(rx, ry + 15 * u); c.stroke();
    }
  }

  function uniforms(lt, t, L) {
    return {
      uU: L.uc,
      uSmear: tw(lt, 0.12, 0.7, E.out) * (1 + 1.5 * tw(lt, 1.1, 1.55, E.inOut)) * (1 - tw(lt, 1.84, 2.0, E.soft)),
      uWarp: 0.35 + 1.3 * tw(lt, 1.05, 1.6, E.inOut),
      uDark: MG.dark ? 1 : 0,
    };
  }

  function post(lt) {
    return {
      bloomK: 0.1, thresh: 1.2, ca: 0.3, vig: 0.14, hal: 0.08, grain: 0.07,
      expo: lerp(1.32, 1, E.cubicOut(range(lt, 0, 0.3))),
    };
  }

  const fs = `
uniform float uSmear, uWarp, uDark;
void main(){
  vec2 dp = pix();
  float u = uU;
  // uDark: ?clean=1&dark=1 에서 종이를 어둡게, 먹을 밝게 뒤집음
  vec3 paper = mix(hex(237.,234.,227.), hex(13.,12.,17.), uDark);
  float fib = fbm(dp/(1.6*u)*vec2(.35,1.)) - .5;
  vec3 col = paper * (1. + fib*.035 + (vnoise(dp/(90.*u)) - .5)*.03);
  float fold = (dp.x - uRes.x*.5)/(1.5*u);
  col *= 1. - .035*exp(-fold*fold*.08) + .018*exp(-(fold-3.)*(fold-3.)*.1);

  // 가로 띠: 띠마다 통째로 출렁임 (가끔 한 띠가 툭 밀리는 글리치)
  float bandH = 10.*u;
  float bi = floor(dp.y/bandH);
  float by = (bi + .5)*bandH;
  float wy = by/uRes.y;
  float tick = floor(uT*12.);
  float jit = step(.88, hash12(vec2(bi, tick)))*(hash12(vec2(tick, bi + 3.)) - .5)*80.*u*smoothstep(.5, 1.3, uWarp);
  float wob = sin(wy*13. + uT*3.2)*5.*u + (fbm(vec2(wy*5., uT*.7)) - .5)*46.*u*uWarp + jit;
  vec2 wp = vec2(dp.x - wob, by);

  // 잔상: 왼쪽으로 거슬러 가며 가장 가까운 글자를 찾음 (k=0 은 글자 자신)
  float lenN = uSmear * (150.*u + 640.*u*(.35*hash12(vec2(bi, 11.)) + .65*fbm(vec2(bi*.09, uT*.5))));
  float hitK = 2.;
  for(int k=0;k<48;k++){
    float f = float(k)/47.;
    if(txAt(vec2(wp.x - f*lenN, wp.y)).r > .5){ hitK = f; break; }
  }
  float core = step(hitK, 0.);
  // Develop 과 같은 4단 투명도 → 4×4 디더 (글자 쪽이 진하고 끝으로 갈수록 성김)
  // 글자끼리 붙어 있어 가장 진한 단도 꽉 채우지 않음 (꽉 차면 글자 사이가 메워져 PLAN 이 묻힘)
  float seg = min(3., floor(hitK*4.));
  float tone = seg < .5 ? .7 : seg < 1.5 ? .48 : seg < 2.5 ? .28 : .12;
  // 디더 칸은 정수 픽셀(최소 2px)로: 히어로 상자처럼 작게 그릴 때 칸 크기가 1px·2px 로 섞여 무늬가 어긋나지 않게
  float dc = max(2., floor(2.*u + .5));
  float bd = bayer4(floor(gl_FragCoord.xy/dc));
  float on = (tone > .965 ? 1. : step(bd + .02, tone)) * step(hitK, 1.) * (1. - core);
  vec3 c1 = hex(40.,28.,235.), c2 = hex(108.,78.,255.), c3 = hex(205.,180.,255.);
  vec3 sc = seg < .5 ? c1 : seg < 1.5 ? mix(c1, c2, .6) : seg < 2.5 ? c2 : mix(c2, c3, .5);
  col = mix(col, sc, on);
  // 어두운 판: 막대를 울트라마린으로 (히어로의 흰 글자가 위에 얹혀도 읽히게)
  col = mix(col, mix(hex(18.,14.,32.), hex(62.,46.,236.), uDark), core);

  // 편집 정보(G) · HUD(B)
  vec4 tx = txAt(dp);
  col = mix(col, hex(18.,18.,20.), tx.g);
  col = mix(col, hex(18.,18.,20.)*1.2, tx.b*.9);
  fragColor = vec4(col, 1.);
}`;

  MG.beats = MG.beats || [];
  MG.beats.push({ id: 'A2', name: 'Plan', dur: DUR, fs, text, uniforms, post });
})();
