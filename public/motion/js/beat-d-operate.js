/* 04 OPERATE — 앞 장면의 빛줄기가 행성의 지평선으로 휘어짐. 일출 띠(주황→흰→파랑), 별, 비행체 실루엣과 3색 비행운
   끝: 일출점이 화면 중앙의 4갈래 별로 남고 나머지는 어둠으로 → 피날레의 칩 중심으로 이어짐 */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, lerp, ease: E, text: T } = MG;
  const DUR = 2.6;

  function st(lt, L) {
    const s = {};
    const H = L.H;
    const bend = E.inOut(range(lt, 0.02, 1.15));
    const R = Math.exp(lerp(Math.log(80 * H), Math.log(1.22 * H), bend)) * lerp(1, 1.12, E.soft(range(lt, 1.0, 2.6)));
    const th = ((lerp(-90, -116, bend) - 4 * E.soft(range(lt, 1.0, 2.6))) * Math.PI) / 180;
    const n = [Math.cos(th), Math.sin(th)];
    s.P = [L.cx, L.cy];
    s.n = n;
    s.R = R;
    s.C = [s.P[0] - n[0] * R, s.P[1] - n[1] * R];
    s.atmo = tw(lt, 0.08, 0.8, E.soft);
    s.stars = tw(lt, 0.3, 1.0, E.soft);
    s.fade = tw(lt, 1.95, 2.38, E.soft);
    // 일출점 섬광: 은은하게 → 끝에서 커졌다가 작은 점으로 수렴
    const f1 = tw(lt, 1.76, 2.15, E.out);
    const f2 = tw(lt, 2.2, 2.6, E.inOut);
    s.flare = lerp(lerp(0.18 * s.atmo, 1.5, f1), 1, f2);
    s.flareS = lerp(lerp(60, 170, f1), 46, f2) * L.u;
    // 비행체: 일출점 위를 접선 방향으로 가로지름
    const tdir = [-n[1], n[0]];
    const cp = range(lt, 0.3, 1.95);
    const along = lerp(-0.62, 0.55, cp) * L.W;
    const hgt = 0.012 * H;
    s.craft = [s.P[0] + n[0] * hgt + tdir[0] * along, s.P[1] + n[1] * hgt + tdir[1] * along, Math.atan2(tdir[1], tdir[0])];
    s.craftA = tw(lt, 0.3, 0.45, E.lin) * (1 - tw(lt, 1.82, 2.0, E.lin));
    return s;
  }

  function text(c, lt, t, L) {
    const u = L.u, m = L.m;
    const out = 1 - tw(lt, 1.76, 1.98, E.in);
    const s = st(lt, L);
    const det = tw(lt, 0.55, 1.05, E.lin) * out; // 보조 디테일 등장
    if (det > 0) {
      // G: 궤도 점선 (행성과 같은 중심) + 눈금
      const Ro = s.R + 0.085 * L.H;
      const a0 = Math.atan2(s.n[1], s.n[0]);
      c.save();
      c.strokeStyle = T.ink(1, 0.32 * det);
      c.lineWidth = Math.max(1, 1.1 * u);
      c.setLineDash([7 * u, 9 * u]);
      c.lineDashOffset = -lt * 60 * u;
      c.beginPath();
      c.arc(s.C[0], s.C[1], Ro, a0 - 0.9, a0 + 0.9);
      c.stroke();
      c.setLineDash([]);
      for (let k = -12; k <= 12; k++) {
        const a = a0 + k * 0.07;
        const ca = Math.cos(a), sa = Math.sin(a);
        const r1 = Ro - 4 * u, r2 = Ro + (k % 4 === 0 ? 9 : 4) * u;
        c.beginPath();
        c.moveTo(s.C[0] + ca * r1, s.C[1] + sa * r1);
        c.lineTo(s.C[0] + ca * r2, s.C[1] + sa * r2);
        c.stroke();
      }
      // 궤도를 도는 운영 업무 (출시 뒤에도 계속 도는 일)
      T.font(c, 'mono', 400, 10 * u, { track: 1.2 * u });
      [[-0.32, 'MONITOR'], [0.41, 'UPDATE']].forEach(([off, name], i) => {
        const a = a0 + off + lt * 0.05 * (i ? -1 : 1);
        const px = s.C[0] + Math.cos(a) * Ro, py = s.C[1] + Math.sin(a) * Ro;
        c.save();
        c.translate(px, py);
        c.rotate(Math.PI / 4);
        c.strokeStyle = T.ink(1, 0.8 * det);
        c.strokeRect(-4 * u, -4 * u, 8 * u, 8 * u);
        c.restore();
        c.fillStyle = T.ink(1, 0.6 * det);
        if (!MG.clean) c.fillText(name, px + 10 * u, py - 8 * u);
      });
      c.restore();
      // 비행체 추적 레티클
      if (s.craftA > 0.05) {
        const [qx, qy] = s.craft;
        const b = 22 * u, g = 8 * u;
        c.strokeStyle = T.ink(1, 0.85 * s.craftA * det);
        c.lineWidth = Math.max(1, 1.2 * u);
        c.beginPath();
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([sx, sy]) => {
          c.moveTo(qx + sx * b, qy + sy * (b - g)); c.lineTo(qx + sx * b, qy + sy * b); c.lineTo(qx + sx * (b - g), qy + sy * b);
        });
        c.moveTo(qx + b, qy - b); c.lineTo(qx + b + 26 * u, qy - b - 26 * u); c.lineTo(qx + b + 110 * u, qy - b - 26 * u);
        c.stroke();
        c.fillStyle = T.ink(1, 0.85 * s.craftA * det);
        // 01 Idea 에서 시작한 그 프로젝트가 날고 있음
        if (!MG.clean) c.fillText('new-project', qx + b + 30 * u, qy - b - 32 * u);
      }
    }
    // clean: 큰 헤드라인은 남기고 국문 보조 문장·'운영 중' 글자만 뺌. notype 이면 헤드라인도 뺌
    const x = m, y = m + 168 * u;
    if (!MG.noType) {
      T.font(c, 'display', 500, 60 * u, { track: -1.6 * u });
      T.revealLine(c, MG.ov('operate.en1', 'Launch,'), x - 3 * u, y, 60 * u, tw(lt, 0.42, 0.9) * out, 0, 0.95);
      T.revealLine(c, MG.ov('operate.en2', 'then keep it running.'), x - 3 * u, y + 66 * u, 60 * u, tw(lt, 0.47, 0.95) * out, 0, 0.95);
    }
    if (!MG.clean) {
      T.font(c, 'kr', 400, 19 * u, { track: -0.2 * u });
      c.fillStyle = T.ink(0, 0.62 * tw(lt, 0.6, 1.0, E.lin) * out);
      c.fillText(MG.ov('operate.kr', '출시 이후까지, 함께 운영합니다'), x, y + 112 * u);
    }

    // G: 우측 — 운영 중 표시 + 서비스 심박 (가짜 수치는 두지 않음)
    const tp = tw(lt, 0.55, 1.05, E.lin) * out;
    if (tp > 0) {
      const gx = L.W - m - 190 * u, gy = m + 168 * u - 30 * u, gw = 190 * u, gh = 34 * u;
      T.font(c, 'kr', 500, 15 * u, { track: -0.2 * u });
      c.textAlign = 'right';
      c.fillStyle = T.ink(1, 0.9 * tp);
      if (!MG.clean) c.fillText('운영 중', L.W - m, gy - 14 * u);
      c.textAlign = 'left';
      const blink = 0.55 + 0.45 * Math.cos(lt * 7);
      c.beginPath();
      c.arc(MG.clean ? L.W - m - 4 * u : L.W - m - c.measureText('운영 중').width - 12 * u, gy - 19 * u, 4 * u, 0, Math.PI * 2);
      c.fillStyle = T.ink(1, tp * blink);
      c.fill();
      c.strokeStyle = T.ink(1, 0.9 * tp);
      c.lineWidth = Math.max(1, 1.4 * u);
      c.beginPath();
      for (let k = 0; k <= 64; k++) {
        const f = k / 64;
        const ph = MG.fract(f * 2.2 - lt * 0.9);
        const beat = ph < 0.08 ? Math.sin(ph / 0.08 * Math.PI * 2) * (ph < 0.04 ? 1 : 0.45) : 0;
        const px = gx + f * gw * clamp(tp * 1.2), py = gy + gh * (0.55 - beat * 0.45);
        k ? c.lineTo(px, py) : c.moveTo(px, py);
      }
      c.stroke();
    }
  }

  function uniforms(lt, t, L) {
    const s = st(lt, L);
    return {
      uPl: [s.C[0], s.C[1], s.R],
      uP: s.P,
      uAtmo: s.atmo,
      uStars: s.stars,
      uFade: s.fade,
      uFlare: [s.flare, s.flareS],
      uCraft: [s.craft[0], s.craft[1], s.craft[2], s.craftA],
    };
  }

  function post(lt) {
    return { bloomK: 0.9, thresh: 0.7, ca: 0.6, vig: 0.38, hal: 0.45 };
  }

  const fs = `
uniform vec3 uPl;
uniform vec2 uP, uFlare;
uniform float uAtmo, uStars, uFade;
uniform vec4 uCraft;
float sdTri(vec2 p, vec2 a, vec2 b, vec2 c){
  vec2 e0=b-a, e1=c-b, e2=a-c, v0=p-a, v1=p-b, v2=p-c;
  vec2 pq0=v0-e0*clamp(dot(v0,e0)/dot(e0,e0),0.,1.);
  vec2 pq1=v1-e1*clamp(dot(v1,e1)/dot(e1,e1),0.,1.);
  vec2 pq2=v2-e2*clamp(dot(v2,e2)/dot(e2,e2),0.,1.);
  float s=sign(e0.x*e2.y-e0.y*e2.x);
  vec2 d=min(min(vec2(dot(pq0,pq0),s*(v0.x*e0.y-v0.y*e0.x)),vec2(dot(pq1,pq1),s*(v1.x*e1.y-v1.y*e1.x))),vec2(dot(pq2,pq2),s*(v2.x*e2.y-v2.y*e2.x)));
  return -sqrt(d.x)*sign(d.y);
}
void main(){
  vec2 dp = pix();
  vec4 tx = txAt(dp);
  float u = uU;
  float H = uRes.y;
  vec2 rel = dp - uPl.xy;
  float r = length(rel);
  float d = r - uPl.z;
  float dn = d / H;
  vec2 n = rel / r;
  vec2 nP = normalize(uP - uPl.xy);
  float ang = acos(clamp(dot(n, nP), -1., 1.));
  float arc = ang * uPl.z / H;
  float sunN = exp(-arc*arc/.012);
  float sunW = exp(-arc/.42);

  vec3 col = hex(3.,3.,7.);
  // 별
  vec2 sc = floor(dp/(2.5*u));
  float hs = hash12(sc);
  float star = step(.9972, hs) * (.4 + 1.6*pow(hash12(sc+7.), 6.)) * (.75 + .25*sin(uT*3. + hs*90.));
  col += vec3(.85,.9,1.) * star * uStars * step(0., d);
  // 행성 표면 (어두운 남색 + 경계 근처 구름결)
  float inside = smoothstep(.5, -.5, d);
  vec2 uvp = vec2(ang*uPl.z/H*4., dn*22.);
  float cl = fbm(uvp*vec2(1.,2.6) + vec2(uT*.02, 0.));
  vec3 surf = hex(1.,3.,10.) + vec3(.03,.1,.4)*exp(min(dn,0.)/.09)*(.15 + .85*sunW)*(.35 + 1.1*cl);
  col = mix(col, surf, inside * uAtmo + inside*(1.-uAtmo)*0.);
  // 밤 쪽 도시 불빛: 경계에서의 각도(위도 근사)·경계 방향 거리로 표면 좌표
  float lat = sqrt(max(-d, 0.)/uPl.z);
  vec2 surfP = vec2(ang*uPl.z/H*7., lat*9.);
  float land = smoothstep(.52, .6, fbm(surfP*1.3 + 11.));
  float clus = smoothstep(.6, .78, fbm(surfP*5.5 + 3.)) * land;
  vec2 cg = floor(dp/(1.6*u));
  float hc = hash12(cg + 3.1);
  float city = step(1. - clus*.55, hc) * pow(hash12(cg + 9.7), 2.);
  float nightK = (1. - sunW*1.3) * smoothstep(.004, .03, lat) * smoothstep(.75, .3, lat);
  col += hex(255.,176.,90.) * (city*1.6 + clus*.035) * sat(nightK) * uAtmo * inside;
  // 경계 근처 구름띠 (빛 받는 쪽)
  float cband = smoothstep(.52, .78, fbm(surfP*vec2(1.,5.) + vec2(uT*.03, 0.)));
  col += vec3(.55,.7,1.) * cband * exp(min(dn,0.)/.035) * (.15 + .9*sunW) * inside * uAtmo * .45;
  // 배경 성운 (아주 옅게)
  vec2 nb = dp/uRes.y;
  float neb = fbm(nb*2.2 + vec2(3.1, uT*.01)) * smoothstep(.45, 0., abs(nb.y - nb.x*.35 - .05));
  col += vec3(.08,.05,.19) * neb * neb * uStars * step(0., d) * .8;
  // 밝은 별 몇 개 (십자 스파이크)
  for(int k=0;k<5;k++){
    vec2 sp = vec2(hash12(vec2(float(k), 1.7)), hash12(vec2(float(k), 8.3))) * uRes;
    vec2 q = dp - sp;
    float g = exp(-length(q)/(1.5*u)) + (exp(-abs(q.y)/(.6*u))*exp(-abs(q.x)/(14.*u)) + exp(-abs(q.x)/(.6*u))*exp(-abs(q.y)/(14.*u)))*.5;
    col += vec3(.8,.88,1.) * g * uStars * step(0., d) * (.6 + .4*sin(uT*2. + float(k)*2.));
  }

  // 대기: 바깥 주황 → 경계 흰빛 → 안쪽 파랑
  float o = max(dn, 0.), i = min(dn, 0.);
  float outS = smoothstep(-1.5, 1.5, d);
  vec3 atm = (vec3(1.,.36,.07)*exp(-o/.014)*(.16 + 1.9*sunW)
           + vec3(1.,.12,.02)*exp(-o/.035)*.2*sunW
           + vec3(.12,.3,1.)*exp(-o/.07)*.08) * outS;
  atm += (vec3(.3,.62,1.)*exp(i/.018)*(.25 + 1.6*sunW)
       + vec3(.04,.16,.85)*exp(i/.06)*(.08 + .45*sunW)) * (1. - outS);
  col += atm * uAtmo;
  // 경계선 (시작은 앞 장면의 흰 줄과 같은 모양)
  float ad = abs(d);
  float line = exp(-ad/(1.3*u))*1.6 + exp(-ad/(8.*u))*.25;
  col += mix(vec3(1.), vec3(1.,.96,.9)*(.55 + 1.7*sunW), uAtmo) * line * mix(1., .7 + .5*sunN, uAtmo);

  // 비행체 실루엣 + 적·백·청 비행운
  vec2 cq = rot(uCraft.z) * (dp - uCraft.xy);   // x: 진행 방향
  cq = vec2(dot(dp - uCraft.xy, vec2(cos(uCraft.z), sin(uCraft.z))), dot(dp - uCraft.xy, vec2(-sin(uCraft.z), cos(uCraft.z))));
  float sz = 21.*u;
  float body = sdTri(cq, vec2(sz, 0.), vec2(-sz*.7, sz*.62), vec2(-sz*.7, -sz*.62));
  float fus = length(vec2(max(abs(cq.x) - sz*.7, 0.), cq.y)) - sz*.11;
  float craft = smoothstep(.8, -.8, min(body, fus)) * uCraft.w;
  float behind = step(cq.x, -sz*.5);
  float tl = exp((cq.x + sz*.5)/(uRes.x*.11)) * behind * uCraft.w;
  float spread = 1. + max(-cq.x, 0.)/(uRes.x*.05);
  float sep = 1.8*u*spread;
  float tw_ = .7*u*spread;
  vec3 trail = vec3(1.,.12,.1)*exp(-abs(cq.y - sep)/tw_) + vec3(1.)*exp(-abs(cq.y)/tw_)*1.1 + vec3(.12,.28,1.)*exp(-abs(cq.y + sep)/tw_);
  col += trail * tl * .75 / spread;
  col *= 1. - craft*.96;

  col *= 1. - uFade;
  // 일출점 섬광 + 렌즈 고스트 (일출점에서 사선 방향)
  col += sparkle(dp - uP, uFlare.y, 1.3) * uFlare.x;
  vec2 gd = normalize(vec2(1., -.55));
  for(int k=0;k<3;k++){
    float kk = k==0 ? -.32 : (k==1 ? .24 : .52);
    vec2 gp = uP + gd*kk*uRes.x;
    float gr = (k==1 ? 26. : (k==0 ? 60. : 14.))*u;
    float gl = length(dp - gp);
    float ring = smoothstep(gr, gr*.9, gl) * (.35 + .65*smoothstep(gr*.5, gr, gl));
    vec3 gc = k==0 ? vec3(.2,.35,1.) : (k==1 ? vec3(1.,.45,.15) : vec3(.5,1.,.7));
    col += gc * ring * .06 * uAtmo * (.4 + uFlare.x) * (1. - uFade*.7);
  }
  col += vec3(.35,.55,1.) * exp(-abs(dp.y - uP.y)/(1.4*u)) * exp(-abs(dp.x - uP.x)/(uRes.x*.3)) * uFlare.x * .5;

  // 텍스트
  col = mix(col, vec3(.88), tx.r);
  col = mix(col, vec3(.72), tx.g);
  col = mix(col, vec3(.8), tx.b);
  fragColor = vec4(col, 1.);
}`;

  MG.beats = MG.beats || [];
  MG.beats.push({ id: 'D', name: 'Operate', dur: DUR, gIn: 0.3, fs, text, uniforms, post });
})();
