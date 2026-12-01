/* 02 DESIGN (디더판) — 종이 위 울트라마린 하프톤 하늘 + 바우하우스 구성 (큰 소문자, 붉은 원, 격자 메타)
   끝에서 하프톤 점 하나로 확대 → 화면 전체가 잉크색 → 다음 장면 배경으로 이어짐
   원본(상위 js/beat-b-design.js)과 다른 점: 큰 글자를 두 줄 de / sign 대신 한 줄 design 으로 (줄넘김이 어색하다는 의견) */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, lerp, ease: E, text: T } = MG;
  const DUR = 3.0;
  const ZOOM_A = 1.95, ZOOM_B = 2.96;

  function st(lt, L) {
    const s = {};
    const zp = E.expoIn(range(lt, ZOOM_A, ZOOM_B));
    s.zoom = Math.exp(lerp(0, Math.log(160), zp)) * lerp(1, 1.05, E.soft(range(lt, 0.4, ZOOM_A + 0.2)));
    s.zc = [L.Xc(1496), L.Yc(300)];
    s.inkAll = E.cubicIn(range(lt, 2.42, 2.93));
    s.reveal = tw(lt, 0.0, 0.46, E.out);
    s.circle = E.backOut(range(lt, 0.18, 0.62), 1.6);
    s.drift = E.soft(range(lt, 0.3, 2.9));
    s.move = tw(lt, 1.02, 1.42, E.out); // 중간 재배치
    return s;
  }

  function text(c, lt, t, L) {
    const u = L.uc, m = L.m, X = L.Xc, Y = L.Yc;
    const s = st(lt, L);
    if (s.zoom > 5) return;
    const z = s.zoom;
    c.setTransform(z, 0, 0, z, s.zc[0] * (1 - z), s.zc[1] * (1 - z));

    // 큰 소문자 한 줄 design: 패널 앞 왼쪽 단(X 96~780)에 꼭 맞는 크기로, 기준선은 서비스 목록 위(원본 sign 자리)
    // clean 은 작은 글자(서비스 목록·국문)만 빼고, notype 이면 이 큰 글자도 뺌
    if (!MG.noType) {
      T.font(c, 'display', 800, 292 * u, { track: -16 * u });
      const k = Math.min(1, (X(780) - X(96)) / c.measureText('design').width);
      T.font(c, 'display', 800, 292 * u * k, { track: -16 * u * k });
      T.revealLine(c, 'design', X(96), Y(632), 292 * u * k, tw(lt, 0.03, 0.5), 0, 1, 0.78, 0.26);
    }
    if (!MG.clean) {

    // 디자인 관련 실제 서비스 (fuse.lab 사이트 서비스 목록)
    const mp = tw(lt, 0.32, 0.85, E.lin);
    T.font(c, 'display', 600, 21 * u, { track: -0.2 * u });
    c.fillStyle = T.ink(0, 1);
    ['Brand Website', 'UX · UI Design', 'Digital Experience'].forEach((l, i) =>
      c.fillText(T.decode(l, clamp(mp * 1.3 - i * 0.15), 50 + i, t), X(104), Y(770 + i * 28)));
    T.font(c, 'kr', 500, 20 * u, { track: -0.3 * u });
    [MG.ov('design.kr1', '생각을 형태로,'), '형태를 경험으로'].forEach((l, i) => {
      c.fillStyle = T.ink(0, tw(lt, 0.4 + i * 0.05, 0.75 + i * 0.05, E.lin));
      c.fillText(l, X(404), Y(770 + i * 28));
    });
    }

    // 점 격자 (4×3)
    for (let i = 0; i < 12; i++) {
      const p = E.backOut(range(lt, 0.42 + i * 0.025, 0.62 + i * 0.025), 2);
      if (p <= 0) continue;
      c.beginPath();
      c.arc(X(640 + (i % 4) * 22), Y(782 + Math.floor(i / 4) * 22), 4.2 * u * p, 0, Math.PI * 2);
      c.fillStyle = T.ink(0, 1);
      c.fill();
    }
    // 작은 붉은 사각형 자리 (셰이더에서 붉게 칠함 → G)
    const sq = tw(lt, 0.5, 0.68, E.out);
    c.fillStyle = T.ink(1, 1);
    c.fillRect(X(104), Y(936), 16 * u * sq, 16 * u * sq);

    // 재단선 (패널 모서리)
    const cp = tw(lt, 0.2, 0.55, E.out);
    const P = [X(820), Y(138), X(1816), Y(942)];
    const g = 14 * u, ln = 26 * u * cp;
    c.strokeStyle = T.ink(0, 1);
    c.lineWidth = Math.max(1, 1.2 * u);
    c.beginPath();
    [[P[0], P[1], -1, -1], [P[2], P[1], 1, -1], [P[0], P[3], -1, 1], [P[2], P[3], 1, 1]].forEach(([x, y, sx, sy]) => {
      c.moveTo(x + sx * g, y); c.lineTo(x + sx * (g + ln), y);
      c.moveTo(x, y + sy * g); c.lineTo(x, y + sy * (g + ln));
    });
    c.stroke();

    // R: 디자인 도구의 선택 상태 — 원이 옮겨질 때 크기 표기와 커서
    const sel = tw(lt, 0.86, 1.0, E.lin) * (1 - tw(lt, 1.62, 1.75, E.lin));
    if (sel > 0) {
      const cc = circleAt(lt, L);
      const r = cc[2];
      T.font(c, 'mono', 500, 12 * u, { track: 0.6 * u });
      c.fillStyle = T.ink(0, sel);
      // 파란 배지 위 흰 글자 (배지는 셰이더가 그림)
      const [lab] = MG.clean ? [''] : selLabels(lt, L);
      c.textAlign = 'center';
      c.fillText(lab, cc[0], cc[1] + r + 30 * u);
      c.textAlign = 'left';
      // 화살표 커서 (오른쪽 아래 핸들을 잡고 끄는 중)
      const ax = cc[0] + r * 0.72 + 4 * u, ay = cc[1] + r * 0.72 + 4 * u;
      c.save();
      c.translate(ax, ay);
      c.scale(u * 1.2, u * 1.2);
      c.beginPath();
      c.moveTo(0, 0); c.lineTo(0, 17); c.lineTo(4.5, 12.5); c.lineTo(8, 20); c.lineTo(10.5, 19); c.lineTo(7, 11.5); c.lineTo(13, 11.5); c.closePath();
      c.fillStyle = T.ink(0, sel);
      c.fill();
      c.restore();
    }
    c.setTransform(1, 0, 0, 1, 0, 0);
  }

  function circleAt(lt, L) {
    const s = st(lt, L);
    const X = L.Xc, Y = L.Yc, u = L.uc;
    return [lerp(X(806), X(1232), s.move) - 18 * u * s.drift, lerp(Y(636), Y(560), s.move) + 10 * u * s.drift, lerp(228, 196, s.move) * u * s.circle];
  }

  // 선택 표기 배지 폭 (JetBrains Mono 12px: 글자당 0.6em + 자간 0.6px)
  function selLabels(lt, L) {
    const cc = circleAt(lt, L), u = L.uc, d = Math.round((cc[2] / u) * 2);
    return [d + ' × ' + d, 'X ' + Math.round(cc[0] / u) + '  Y ' + Math.round(cc[1] / u)];
  }
  function badgeW(lt, L) {
    const u = L.uc, [a, b] = selLabels(lt, L);
    return [a.length * 7.8 * u + 14 * u, b.length * 7.8 * u + 12 * u];
  }

  function uniforms(lt, t, L) {
    const s = st(lt, L);
    const X = L.Xc, Y = L.Yc, u = L.uc;
    return {
      uPanel: [X(820), Y(138), X(1816), Y(942)],
      uReveal: s.reveal,
      uCircle: circleAt(lt, L),
      uSel: tw(lt, 0.86, 1.0, E.lin) * (1 - tw(lt, 1.62, 1.75, E.lin)),
      uBadge: MG.clean ? [0, 0] : badgeW(lt, L),
      uDark: MG.dark ? 1 : 0,
      uZoom: s.zoom,
      uZC: s.zc,
      uInkAll: s.inkAll,
      uCell: lerp(8.5, 12, s.move) * u,
      uU: u,
    };
  }

  function post(lt) {
    return {
      bloomK: 0.12, thresh: 1.2, ca: 0.25, vig: 0.14, hal: 0.1,
      grain: 0.07,
    };
  }

  const fs = `
uniform vec4 uPanel;
uniform float uReveal, uZoom, uInkAll, uCell;
uniform vec3 uCircle;
uniform float uSel;
uniform vec2 uZC, uBadge;
uniform float uDark;
float rbox(vec2 p, vec2 b, float r){ vec2 d = abs(p) - b + r; return length(max(d, 0.)) + min(max(d.x, d.y), 0.) - r; }
void main(){
  vec2 dp = pix();
  vec4 tx = txAt(dp);
  float u = uU;
  vec2 q = uZC + (dp - uZC)/uZoom;          // 확대 전 레이아웃 좌표
  // uDark: ?clean=1&dark=1 에서 종이를 어둡게
  vec3 paper = mix(hex(237.,234.,227.), hex(13.,13.,17.), uDark);
  vec3 ink = hex(36.,67.,224.);
  vec3 red = hex(230.,69.,45.);
  vec3 black = hex(18.,18.,20.);

  // 종이결
  float fib = fbm(dp/(1.6*u)*vec2(.35,1.)) - .5;
  vec3 col = paper * (1. + fib*.035 + (vnoise(dp/(90.*u))-.5)*.03);

  // 패널 (아래에서 위로 열림)
  float y0 = mix(uPanel.w, uPanel.y, uReveal);
  vec2 pw = vec2(fwidth(q.x), fwidth(q.y));
  float inPanel = smoothstep(uPanel.x - pw.x, uPanel.x + pw.x, q.x) * smoothstep(uPanel.z + pw.x, uPanel.z - pw.x, q.x)
                * smoothstep(y0 - pw.y, y0 + pw.y, q.y) * smoothstep(uPanel.w + pw.y, uPanel.w - pw.y, q.y);
  inPanel = max(inPanel, uInkAll);

  // 하늘과 구름 (밀도 = 잉크량)
  vec2 cp = (q - uPanel.xy)/(430.*u);
  float y01 = sat((q.y - uPanel.y)/(uPanel.w - uPanel.y));
  vec2 w = vec2(fbm(cp*1.4 + vec2(uT*.035, 0.)), fbm(cp*1.4 + vec2(5.2, 1.3) - uT*.02));
  float c = fbm(cp*vec2(1.1,1.6) + w*.9 + vec2(uT*.05, 0.));
  c += (y01 - .55)*.42;
  float cloud = smoothstep(.42, .74, c);
  float shade = smoothstep(.55, .95, fbm(cp*2.3 + w*1.3 + 3.1));
  float dens = mix(.86, .42, y01) * (1. - cloud) + cloud * (.06 + .28*shade*(1.-y01*.4));
  dens = mix(dens, 1.02, uInkAll);

  // 15° 사인 스크린 하프톤 (점 → 체커 → 구멍으로 연속)
  vec2 hq = rot(radians(15.)) * (q / uCell);
  float v = .5 + .25*(cos(TAU*hq.x) + cos(TAU*hq.y));
  float jit = (hash12(floor(hq)) - .5)*.05;
  float e = v - (1. - dens) + jit;
  float aa = fwidth(e)*.8;
  float dotInk = smoothstep(-aa, aa, e);
  col = mix(col, ink, dotInk * inPanel);

  // 붉은 원 (곱하기, 살짝 어긋난 판)
  float cd = length(q - uCircle.xy - vec2(1.2*u, -.8*u)) - uCircle.z;
  float cw = fwidth(cd);
  float circ = smoothstep(cw, -cw, cd) * step(.5, uCircle.z);
  // 종이색일 때는 곱하기(겹쳐 찍힌 판), 어두운 종이일 때는 망점이 붉은 원을 살짝 어둡게
  col = mix(col*mix(vec3(1.), red/paper, circ), mix(col, red*(1. - .42*dotInk*inPanel), circ), uDark);

  // 선택 상자 + 핸들 (디자인 도구 파랑)
  float bm = 0.;
  if(uSel > 0.){
    vec3 ui = hex(13.,153.,255.);
    // 크기 배지 (원을 줄이는 동안 숫자가 바뀜)
    vec2 c1 = vec2(uCircle.x, uCircle.y + uCircle.z + 25.6*u);
    bm = smoothstep(.7, -.7, rbox(q - c1, vec2(uBadge.x*.5, 10.*u), 3.*u)) * uSel * step(1., uBadge.x);
    col = mix(col, ui, bm);
    vec2 bq = abs(q - uCircle.xy) - vec2(uCircle.z);
    float edge = abs(max(bq.x, bq.y));
    col = mix(col, ui, smoothstep(1.4*u, .4*u, edge) * uSel);
    for(int i=0;i<8;i++){
      float a = float(i)*.785398;
      vec2 hp = uCircle.xy + vec2(cos(a), sin(a)) * uCircle.z * (i - (i/2)*2 == 0 ? 1. : 1.41421);
      vec2 hq2 = abs(q - hp);
      float h = max(hq2.x, hq2.y);
      col = mix(col, ui, smoothstep(5.*u, 4.2*u, h) * uSel);
      col = mix(col, vec3(1.), smoothstep(3.6*u, 2.8*u, h) * uSel);
    }
  }

  // 텍스트: R 먹색, G 붉은 사각, B HUD
  col = mix(col, mix(mix(black, hex(222.,218.,210.), uDark), vec3(1.), bm), tx.r * (1. - uInkAll));
  col = mix(col, red, tx.g);
  col = mix(col, mix(black*1.2, vec3(.8), smoothstep(.2, .9, uInkAll)), tx.b * .9);

  fragColor = vec4(col, 1.);
}`;

  MG.beats = MG.beats || [];
  MG.beats.push({ id: 'B', name: 'Design', dur: DUR, gIn: 0.3, fs, text, uniforms, post });
})();
