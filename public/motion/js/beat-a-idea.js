/* 01 IDEA — 터미널 커서가 접히며 한 점이 되고, 그 점이 네 갈래 별로 피어남
   레퍼런스: CRT 터미널, 4갈래 별, THE COORDINATE 의 붉은·파란 그라디언트 블러 (별빛을 받는 구체로 입체화) */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, lerp, ease: E, text: T } = MG;
  const DUR = 2.5;
  const BORN = 0.86;

  function st(lt, L) {
    const u = L.u;
    const s = {};
    // 커서: 깜빡임 → 가로로 펴짐 → 한 점으로 접힘
    const blinkOn = (lt > 0.06 && lt < 0.26) || (lt > 0.33 && lt < BORN);
    const stretch = tw(lt, 0.5, 0.62, E.out);
    const collapse = E.expoIn(range(lt, 0.63, BORN));
    s.curHW = lerp(lerp(7 * u, 280 * u, stretch), 1.0 * u, collapse);
    s.curHH = lerp(lerp(13 * u, 0.9 * u, stretch), 0.9 * u, collapse);
    s.curA = blinkOn ? 1 + collapse * 2.5 : 0;
    // 별
    const born = range(lt, BORN, BORN + 0.45);
    s.star = lt < BORN ? 0 : E.out(born);
    const grow = E.expoIn(range(lt, 2.0, 2.5));
    s.starS = 78 * u * (0.25 + 0.75 * E.backOut(born, 2.2)) * (1 + 0.06 * Math.sin(lt * 2.1)) * (1 + grow * 9);
    s.starRot = 0.3 * E.soft(range(lt, BORN, 2.5)) - 0.12;
    s.orb = tw(lt, BORN - 0.02, 1.45, E.out) * (1 - 0.6 * grow);
    s.push = lerp(1, 1.18, E.soft(range(lt, BORN, 2.5)));
    s.flash = E.expoIn(range(lt, 2.12, 2.5));
    s.pop = lt > BORN ? Math.exp(-(lt - BORN) * 8) : 0; // 탄생 순간 섬광
    s.pulse = Math.exp(-Math.pow((lt - 1.62) / 0.07, 2)); // 중간 재점화
    s.star *= 1 + s.pulse * 0.9;
    s.starS *= 1 + s.pulse * 0.6;
    return s;
  }

  function text(c, lt, t, L) {
    const u = L.u, m = L.m;
    // G: 프롬프트 (커서 왼쪽에 타이핑)
    const pr = tw(lt, 0.04, 0.4, E.lin);
    const fadeP = 1 - tw(lt, 0.5, 0.6, E.lin);
    if (pr > 0 && fadeP > 0 && !MG.clean) {
      const full = 'fuse.lab  ~/new-project  %  init --idea';
      const n = Math.floor(full.length * pr);
      T.font(c, 'mono', 400, 19 * u, { track: 0.4 * u });
      c.textAlign = 'right';
      c.fillStyle = T.ink(1, 0.85 * fadeP);
      c.fillText(full.slice(0, n), L.cx - 22 * u, L.cy + 7 * u);
      c.textAlign = 'left';
    }
    // R: 보조선과 좌표 표기 (THE COORDINATE 포스터의 얇은 작도선)
    const s = st(lt, L);
    const cA = tw(lt, BORN + 0.05, BORN + 0.45, E.lin) * (1 - tw(lt, 1.98, 2.18, E.in));
    if (cA > 0) {
      const H = L.H, a = lt * 0.06, ca = Math.cos(a), sa = Math.sin(a);
      const toPx = (x, y) => [L.cx + (ca * x - sa * y) * H * s.push, L.cy + (sa * x + ca * y) * H * s.push];
      c.lineWidth = Math.max(1, 1 * u);
      // 별을 지나는 큰 원과 작은 원, 눈금
      c.strokeStyle = T.ink(0, 0.22 * cA);
      c.beginPath(); c.arc(L.cx, L.cy, 0.3 * H * s.push, 0, Math.PI * 2 * E.out(cA)); c.stroke();
      c.strokeStyle = T.ink(0, 0.14 * cA);
      c.beginPath(); c.arc(L.cx, L.cy, 0.12 * H * s.push, 0, Math.PI * 2); c.stroke();
      c.strokeStyle = T.ink(0, 0.4 * cA);
      for (let k = 0; k < 72; k++) {
        const g = (k / 72) * Math.PI * 2 + a, r1 = 0.3 * H * s.push, r2 = r1 + (k % 6 === 0 ? 10 : 4) * u;
        c.beginPath(); c.moveTo(L.cx + Math.cos(g) * r1, L.cy + Math.sin(g) * r1); c.lineTo(L.cx + Math.cos(g) * r2, L.cy + Math.sin(g) * r2); c.stroke();
      }
      // 흩어진 생각 세 개: 천체마다 아직 답이 없는 질문 (02 Plan 의 USERS·SCOPE·SCHEDULE 이 답함)
      const pts = [[-0.40 + 0.02 * Math.sin(lt * 0.6), 0.24, 'WHAT', '무엇을 만들까'], [0.46, -0.20 + 0.02 * Math.cos(lt * 0.7), 'WHO', '누구를 위해'], [0.34 + 0.03 * Math.sin(lt * 0.4), -0.31, 'WHEN', '언제까지']];
      if (!MG.clean) pts.forEach(([x, y, en, kr], i) => {
        const [px, py] = toPx(x, y);
        const q = clamp(cA * 1.4 - i * 0.15);
        const lx = px + (i === 0 ? -60 : 60) * u, ly = py - 60 * u;
        const ex = lx + (i === 0 ? -80 : 80) * u;
        c.strokeStyle = T.ink(0, 0.5 * q);
        c.beginPath(); c.moveTo(px, py); c.lineTo(lx, ly); c.lineTo(ex, ly); c.stroke();
        c.beginPath(); c.arc(px, py, 3 * u, 0, Math.PI * 2); c.stroke();
        c.textAlign = i === 0 ? 'right' : 'left';
        const tx = ex + (i === 0 ? -10 : 10) * u;
        T.font(c, 'mono', 500, 11 * u, { track: 1.6 * u });
        c.fillStyle = T.ink(0, 0.6 * q);
        c.fillText(T.decode(en, q, 70 + i, t), tx, ly - 10 * u);
        T.font(c, 'kr', 500, 17 * u, { track: -0.2 * u });
        c.fillStyle = T.ink(0, 0.85 * q);
        c.fillText(kr + '?', tx, ly + 12 * u);
      });
      c.textAlign = 'left';
      // 작은 맞춤 십자
      [[0.18, 0.2], [0.82, 0.16], [0.88, 0.78], [0.3, 0.86]].forEach(([fx, fy]) => {
        const px = L.W * fx, py = L.H * fy, r = 6 * u;
        c.strokeStyle = T.ink(0, 0.4 * cA);
        c.beginPath(); c.moveTo(px - r, py); c.lineTo(px + r, py); c.moveTo(px, py - r); c.lineTo(px, py + r); c.stroke();
      });
    }

    // R: 헤드라인 (좌하단, 줄 단위 리빌) — clean 에서는 큰 헤드라인만, notype 이면 생략
    if (MG.noType) return;
    const out = 1 - tw(lt, 1.98, 2.18, E.in);
    // clean(히어로 상자 안): 아래쪽은 히어로 글자가 덮으므로 헤드라인을 왼쪽 위로
    const by = MG.clean ? m + 168 * u + 66 * u : L.H - m - 118 * u;
    T.font(c, 'display', 500, 62 * u, { track: -1.6 * u });
    T.revealLine(c, 'A spark', m - 3 * u, by - 66 * u, 62 * u, tw(lt, 0.98, 1.46) * out, 0, 0.95);
    T.revealLine(c, 'worth building.', m - 3 * u, by, 62 * u, tw(lt, 1.03, 1.51) * out, 0, 0.95);
    T.font(c, 'kr', 400, 19 * u, { track: -0.2 * u });
    c.fillStyle = T.ink(0, 0.62 * tw(lt, 1.15, 1.55, E.lin) * out);
    if (!MG.clean) c.fillText('모든 프로젝트는 작은 아이디어에서 시작합니다', m, by + 46 * u);
  }

  function uniforms(lt, t, L) {
    const s = st(lt, L);
    return {
      uC: [L.cx, L.cy],
      uStar: s.star,
      uStarS: s.starS,
      uStarRot: s.starRot,
      uOrb: s.orb,
      uPush: s.push,
      uCur: [L.cx, L.cy, s.curHW, s.curHH],
      uCurA: s.curA,
      uFlash: s.flash,
      uPop: s.pop + s.pulse * 0.6,
    };
  }

  function post(lt) {
    const crt = 0.7 * (1 - tw(lt, 0.55, 0.95, E.lin));
    const s = (lt > BORN ? Math.exp(-(lt - BORN) * 6) : 0) + Math.exp(-Math.pow((lt - 1.62) / 0.07, 2)) * 0.6;
    return {
      bloomK: 0.85 + s * 0.6, thresh: 0.75, ca: 0.55 + s * 1.5, vig: 0.42, crt, glitch: (lt > BORN && lt < BORN + 0.12 ? 0.3 : 0) + Math.exp(-Math.pow((lt - 1.62) / 0.05, 2)) * 0.3,
      expo: 1, lift: 0.0,
    };
  }

  const fs = `
uniform vec2 uC;
uniform float uStar, uStarS, uStarRot, uOrb, uPush, uCurA, uFlash, uPop;
uniform vec4 uCur;
// 크레이터 셀: 빛 쪽 안벽은 밝고 반대쪽은 그늘, 테두리는 살짝 솟음
float craters(vec2 q, float seed, vec2 L2){
  vec2 g = floor(q), f = fract(q);
  float v = 0.;
  for(int j=-1;j<=1;j++) for(int i=-1;i<=1;i++){
    vec2 o = vec2(float(i), float(j));
    vec2 cid = g + o + seed;
    if(hash12(cid + 3.7) < .42) continue;
    vec2 h = vec2(hash12(cid), hash12(cid + 17.3))*.8 + .1;
    float rr = .12 + .26*hash12(cid + 41.);
    vec2 v2 = (f - o - h)/rr;
    float dd = length(v2);
    float side = dot(v2/(dd + 1e-4), L2);
    v += smoothstep(1., .6, dd)*(side*.5 - .18) + exp(-((dd - 1.)*(dd - 1.))/.0256)*(.22 - side*.2);
  }
  return v;
}
// 별빛을 받는 구체 — kind 0 가스 행성, 1 얼음 위성, 2 역광 행성
// zs: 별의 깊이 (음수 = 구체 뒤에서 비춤 → 초승달)
vec3 planet(vec2 q, vec2 c, float R, float zs, float kind, float seed, vec3 atm, float pxq, float t, out float m, out vec3 glow){
  vec2 d = (q - c)/R;
  float r = length(d);
  float px = pxq/R;
  m = smoothstep(1. + px, 1. - px, r);
  vec3 S = vec3(0., 0., zs);
  // 바깥 대기광: 가장자리 지점이 별을 향하는 정도
  vec2 n2 = d/(r + 1e-5);
  float limbL = dot(vec3(n2, 0.), normalize(S - vec3(c + n2*R, 0.)));
  float lit = sat(limbL*1.15 + .2 + sat(-zs*3.)*.35);
  float od = max(r - 1., 0.)*R;
  float haze = kind < .5 ? 1. : .45;
  glow = atm*(exp(-od/.0045)*.85 + exp(-od/.035)*.32 + exp(-od/.13)*.16*haze)*lit*lit*(1. - m);
  vec3 surf = vec3(0.);
  if(r < 1. + px){
    float z = sqrt(sat(1. - r*r));
    vec3 N = vec3(d, z);
    vec3 Ld = normalize(S - (vec3(c, 0.) + N*R));
    float ndl = dot(N, Ld);
    vec2 L2 = normalize(-c);
    // 표면 좌표: 기울어진 자전축 + 자전
    vec2 nt = rot(.32 + seed)*N.xy;
    float lat = asin(clamp(nt.y, -1., 1.));
    float lon = atan(nt.x, N.z + 1e-5) + t*(.07 + .05*kind) + seed;
    vec3 alb;
    if(kind < .5){
      // 가스 행성: 흐르는 띠 + 띠 경계 난류 + 소용돌이 반점
      float w = fbm(vec2(lon*1.3, lat*4.2) + seed*7.);
      float bnd = sin(lat*17. + w*5.)*.5 + .5;
      float fine = fbm(vec2(lon*3.2, lat*38. + w*7.));
      alb = mix(vec3(.012,.035,.4), vec3(.06,.19,1.05), bnd);
      alb = mix(alb, vec3(.4,.56,1.25), smoothstep(.55, .82, fine)*.5);
      alb *= .82 + .36*fbm(vec2(lon*9., lat*60.));
      vec2 sq = vec2((lon - 1.2 - seed)*1.2, (lat + .33)*3.4);
      float spot = exp(-dot(sq, sq)*7.);
      float swirl = sin(atan(sq.y, sq.x + 1e-5)*2. + length(sq)*14. - t*.8)*.5 + .5;
      alb = mix(alb, mix(vec3(.5,.66,1.3), vec3(.85,.9,1.35), swirl), spot*.7);
    } else if(kind < 1.5){
      // 얼음 위성: 바다 무늬 + 두 크기의 크레이터 + 미세 결
      vec2 uvs = vec2(lon, lat)*2.;
      float mar = fbm(uvs*1.4 + seed*5.);
      float cr = craters(uvs*4.5, seed, L2) + craters(uvs*11. + 3.1, seed + 9., L2)*.55;
      alb = mix(vec3(.2,.27,.46), vec3(.66,.75,.92), smoothstep(.34, .64, mar));
      alb *= 1. + cr*.75;
      alb *= .86 + .28*vnoise(uvs*48.);
    } else {
      // 어두운 행성: 거의 검은 표면 + 희미한 띠
      float w = fbm(vec2(lon*2., lat*7.) + seed*3.);
      alb = vec3(.09,.06,.08)*(.6 + .8*w);
    }
    float diff = smoothstep(-.03, .8, ndl);
    float term = exp(-ndl*ndl/.005)*step(-.25, ndl);
    surf = alb*vec3(1., .88, .78)*diff*1.75;
    // 명암 경계의 붉은 산란 (붉은 열기와 파랑이 만나는 띠)
    surf += vec3(1., .26, .07)*term*(kind < .5 ? .2 : kind < 1.5 ? .05 : .12);
    // 밤 면: 별의 붉은 열기가 희미하게 비침
    surf += alb*vec3(.09,.035,.045)*.4;
    // 가장자리 대기 (프레넬)
    float fr = pow(1. - z, 2.4);
    surf += atm*fr*sat(ndl*1.4 + .4)*1.1;
    if(kind > .5 && kind < 1.5){
      vec3 Hh = normalize(Ld + vec3(0., 0., 1.));
      surf += vec3(.8,.9,1.)*pow(sat(dot(N, Hh)), 36.)*.3*step(0., ndl);
    }
  }
  return surf;
}
void main(){
  vec2 dp = pix();
  vec4 tx = txAt(dp);
  float u = uU;
  vec2 p = (dp - uC)/uRes.y/uPush;
  vec3 col = hex(5.,5.,9.);

  // 항성과 세 천체 — THE COORDINATE 의 붉은 열기·울트라마린 초승달·검은 원을 입체로
  float t = uLT;
  vec2 pr = rot(t*.06) * p;
  float pxq = 1./(uRes.y*uPush);
  float grainN = hash12(dp + floor(uT*24.)*vec2(13.1,7.7));
  // 항성: 주연 감광 원반 + 쌀알 무늬, 채층 고리, 홍염, 코로나 줄기
  float rr = length(pr);
  vec2 dir = pr/(rr + 1e-5);
  const float Rs = .03;
  float mu = sqrt(sat(1. - (rr/Rs)*(rr/Rs)));
  float gran = vnoise(pr*260. + t*.8)*.6 + vnoise(pr*540. - t)*.4;
  float disc = smoothstep(Rs + pxq, Rs - pxq, rr);
  vec3 sun = mix(vec3(1.,.16,.03), vec3(1.,.74,.5), pow(mu, .6))*(.45 + 1.1*mu)*(.7 + .6*gran)*disc;
  float ab = max(rr - Rs, 0.);
  float chrom = exp(-ab/.0022)*(1. - disc);
  float prom = smoothstep(.52, .8, fbm(dir*8. + vec2(t*.25, -ab*45.)))*exp(-ab/.016)*(1. - disc);
  float a1 = fbm(dir*2.3 + vec2(3.1, t*.04));
  float a2 = vnoise(dir*26. + vec2(ab*6. - t*.2, 0.));
  float s1 = smoothstep(.32, .72, a1);
  float cor = exp(-ab/(.018 + .085*s1))*(.1 + 1.1*s1 + .8*pow(a2, 2.5)*(.35 + s1))*(1. - disc);
  // 별을 감싼 세로로 긴 붉은 열기
  vec2 r1 = pr - vec2(-.008, .012);
  float heat = exp(-dot(r1*vec2(1.35,.9), r1*vec2(1.35,.9))/.014);
  float heat2 = exp(-dot(pr - vec2(.05,-.06), pr - vec2(.05,-.06))/.05);
  vec3 orbs = sun + vec3(1.,.32,.1)*chrom*1.5 + vec3(1.,.14,.03)*prom*2.2
            + mix(vec3(1.,.3,.08), vec3(.85,.08,.02), sat(ab/.12))*cor*.85
            + vec3(1.,.13,.025)*heat*.7 + vec3(.9,.08,.02)*heat2*.26;
  orbs *= mix(1., .5 + 1.0*grainN, .25*(1. - disc));
  // 천체: B 얼음 위성(반달 이상), C 역광의 어두운 행성(B 앞), A 울트라마린 가스 행성(초승달)
  float mA, mB, mC; vec3 gA, gB, gC;
  vec3 sB = planet(pr, vec2(.46, -.20 + .02*cos(t*.7)), .115, .25, 1., 2.3, vec3(.45,.65,1.2), pxq, t, mB, gB);
  vec3 sC = planet(pr, vec2(.34 + .03*sin(t*.4), -.31), .12, -.3, 2., 5.1, vec3(1.,.34,.1), pxq, t, mC, gC);
  vec3 sA = planet(pr, vec2(-.40 + .02*sin(t*.6), .24), .27, -.1, 0., .7, vec3(.08,.26,1.3), pxq, t, mA, gA);
  float gk = mix(1., .7 + .6*grainN, .3);
  orbs = mix(orbs + gB*gk, sB, mB);
  orbs = mix(orbs + gC*gk, sC, mC);
  orbs = mix(orbs + gA*gk, sA, mA);
  col += orbs * uOrb;

  // 떠다니는 빛 입자 (깊이감)
  for(int k=0;k<26;k++){
    float fk = float(k);
    vec2 base = vec2(hash12(vec2(fk, 2.3)), hash12(vec2(fk, 7.9)));
    float depth = .4 + hash12(vec2(fk, 4.4))*1.6;
    vec2 pp = (base - .5) * vec2(uRes.x/uRes.y, 1.) * 1.3;
    pp += vec2(sin(uLT*.4 + fk), cos(uLT*.33 + fk*1.7)) * .015 * depth;
    pp *= mix(1., uPush, depth*.6);
    vec2 bp = uC + pp*uRes.y;
    float rad = (1.5 + 6.*hash12(vec2(fk, 9.1))) * u * depth;
    float bd = length(dp - bp);
    float disk = smoothstep(rad, rad*.55, bd) * (.5 + .5*smoothstep(rad*.5, rad, bd));
    vec3 bc2 = mix(vec3(1.,.45,.2), vec3(.4,.6,1.), hash12(vec2(fk, 5.5)));
    col += bc2 * disk * .06 * uOrb / depth;
  }

  // 커서 (인광 흰빛)
  vec2 cq = abs(dp - uCur.xy) - uCur.zw;
  float cur = smoothstep(.75, -.75, max(cq.x, cq.y));
  col += vec3(.78,1.,.86) * cur * uCurA * 2.2;
  col += vec3(.4,.8,.6) * exp(-length(max(cq,0.))/(10.*u)) * uCurA * .25;

  // 네 갈래 별 + 아나모픽 줄빛
  vec2 sp = rot(uStarRot) * (dp - uC);
  col += sparkle(sp, uStarS, 1.) * uStar;
  vec2 dq = dp - uC;
  col += vec3(.35,.55,1.) * exp(-abs(dq.y)/(1.4*u)) * exp(-abs(dq.x)/(uRes.x*.28)) * uStar * .9;
  col += vec3(1.) * exp(-length(dq)/(60.*u)) * uPop * 2.;

  // 텍스트: R 헤드라인, G 프롬프트(인광), B HUD
  col = mix(col, vec3(.86), tx.r);
  col = mix(col, vec3(.62,.95,.72)*1.15, tx.g);
  col = mix(col, vec3(.8), tx.b);

  // 별에서 퍼지는 흰 조리개 → 다음 장면의 종이로 이어짐
  float rad = uFlash * length(uRes) * 1.15;
  float iris = smoothstep(rad, rad*.45 - 1., length(dq));
  col = mix(col, vec3(1.05,1.03,1.)*1.45, max(iris, uFlash*uFlash*.5));
  fragColor = vec4(col, 1.);
}`;

  MG.beats = MG.beats || [];
  MG.beats.push({ id: 'A', name: 'Idea', dur: DUR, hits: [{ at: BORN, amp: 7 }], fs, text, uniforms, post });
})();
