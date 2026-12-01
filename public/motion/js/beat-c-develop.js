/* 03 DEVELOP — 울트라마린 위 계단식 글자 + 픽셀 스트레치 잔상 (FEELS FAST 포스터의 문법)
   잔상은 글자 앞 모서리 1px 열을 가로로 늘린 것 → 단계별 투명도는 셰이더에서 4×4 디더로 찍힘
   끝: 모든 줄이 화면 밖으로 빠지며 줄무늬가 되고, 세로로 접혀 한 줄의 빛 → 다음 장면의 지평선 */
(function () {
  const MG = window.MG;
  const { clamp, range, tw, lerp, ease: E, text: T } = MG;
  const DUR = 2.3;
  const WORD = 'DEVELOP';
  const NB = 5;
  let rows = [];

  function setup(L) {
    const u = L.uc;
    const size = 148 * u;
    rows = WORD.split('').map((ch, i) => {
      const cv = document.createElement('canvas');
      const c = cv.getContext('2d');
      T.font(c, 'display', 900, size, { stretch: 'expanded' });
      const mt = c.measureText(ch);
      const asc = Math.ceil(mt.actualBoundingBoxAscent);
      const left = Math.floor(mt.actualBoundingBoxLeft || 0);
      const w = Math.ceil(mt.actualBoundingBoxRight + left) + 6;
      const h = asc + 4;
      cv.width = Math.max(4, w);
      cv.height = Math.max(4, h);
      T.font(c, 'display', 900, size, { stretch: 'expanded' });
      c.fillStyle = '#ff0000';
      if (MG.noType) {
        // 큰 글자까지 뺀 판: 글자와 같은 폭·높이의 블록 (앞 모서리 잔상은 그대로 생김)
        c.fillRect(0, 2, cv.width, asc);
      } else c.fillText(ch, 3 + left, asc + 2);
      // 밴드별 앞 모서리 열
      const d = c.getImageData(0, 0, cv.width, cv.height).data;
      const edges = [];
      for (let b = 0; b < NB; b++) {
        const yy = Math.floor(2 + ((b + 0.5) / NB) * asc);
        let e = 0;
        for (let x = 0; x < cv.width; x++) if (d[(yy * cv.width + x) * 4 + 3] > 140) { e = x; break; }
        edges.push(Math.min(cv.width - 1, e + Math.max(1, Math.round(2 * u))));
      }
      const rnd = MG.rng(1000 + i * 77);
      const bands = [];
      for (let b = 0; b < NB; b++) bands.push({ lo: rnd() * 0.42, seed: rnd() });
      return { cv, w: cv.width, h: cv.height, asc, edges, bands, i };
    });
  }

  function rowGeom(r, L) {
    const u = L.uc;
    const rowH = 119 * u;
    const top = L.Yc(118) + r.i * rowH + (rowH - r.asc) / 2 - 2;
    const xf = L.Xc(586 + r.i * 152);
    return { top, xf, rowH };
  }

  function text(c, lt, t, L) {
    const u = L.uc, m = L.m;

    // G: 배경 코드 (위로 흐름)
    const code = [
      'import { idea, plan } from "./brief";',
      'const ui  = design(plan, { grid: 12 });',
      'const app = build(ui).with(["php", "js"]);',
      'await test(app).expect("works");',
      'ship(app, { to: "production" });',
      'monitor(app).forever();',
      '',
    ];
    T.font(c, 'mono', 400, 14.5 * u, { track: 0.2 * u });
    const lh = 27 * u;
    const scroll = lt * 120 * u;
    const codeA = 0.3 * tw(lt, 0.0, 0.3, E.lin);
    const cTop = m + 80 * u, cBot = L.H - m - 56 * u;
    for (let k = -1; k < (MG.clean ? -1 : Math.ceil(L.H / lh) + 2); k++) {
      const y = k * lh - (scroll % lh) + lh;
      const n = k + Math.floor(scroll / lh);
      const line = code[((n % code.length) + code.length) % code.length];
      if (!line || y < cTop || y > cBot) continue;
      const edge = Math.min(1, (y - cTop) / (60 * u), (cBot - y) / (60 * u));
      c.fillStyle = T.ink(1, codeA * edge);
      let shown = String(n + 101).padStart(4, '0') + '   ' + line;
      const typing = y > cBot - lh * 1.5;
      if (typing) shown = shown.slice(0, 7 + Math.floor(((scroll % lh) / lh) * (shown.length - 7)));
      c.fillText(shown, m, y);
      if (typing && Math.floor(lt * 5) % 2 === 0) {
        c.fillStyle = T.ink(1, 0.8 * codeA / 0.3);
        c.fillRect(m + c.measureText(shown).width + 2 * u, y - 13 * u, 8 * u, 16 * u);
      }
    }

    // R: 계단식 글자 + 스트레치 잔상
    rows.forEach((r) => {
      const g = rowGeom(r, L);
      const inP = range(lt, 0.03 + r.i * 0.045, 0.52 + r.i * 0.045);
      if (inP <= 0) return;
      const exP = E.expoIn(range(lt, 1.45 + (6 - r.i) * 0.03, 1.8 + (6 - r.i) * 0.03));
      const xStart = -r.w - 40 * u;
      let x = lerp(xStart, g.xf, E.out(inP));
      x = lerp(x, L.W + 60 * u, exP);
      const bh = r.asc / NB;
      const tick = Math.floor(lt * 15);
      const glitch = lt > 0.6 && lt < 1.45 ? 1 : 0;
      for (let b = 0; b < NB; b++) {
        const bd = r.bands[b];
        const jit = glitch * (MG.hash(r.i * 13 + b * 7 + tick * 1.31) > 0.82 ? (MG.hash(tick + b) - 0.5) * 120 * u : 0);
        let lo = bd.lo * g.xf + jit;
        lo = Math.min(lo, x);
        const span = x - lo;
        if (span < 1) continue;
        const sy = 2 + b * bh;
        const dy = g.top + b * bh;
        const solid = exP;
        const segs = [0.24, 0.46, 0.7, 1.0];
        for (let s = 0; s < 4; s++) {
          const a0 = lo + (span * s) / 4, a1 = lo + (span * (s + 1)) / 4;
          c.globalAlpha = lerp(segs[s], 1, solid);
          c.drawImage(r.cv, r.edges[b], sy, 1, bh + 0.5, a0, dy, a1 - a0 + 0.5, bh + 0.5);
        }
      }
      c.globalAlpha = 1;
      c.drawImage(r.cv, x, g.top - 2);
    });

    // G: 편집기 디테일 — 오른쪽 미니맵, 아래 탭, 타이핑 중인 줄과 캐럿
    const ea = tw(lt, 0.1, 0.4, E.lin) * (1 - tw(lt, 1.5, 1.7, E.lin));
    if (ea > 0) {
      const mx = L.W - m - 64 * u, my0 = L.Yc(300), mh = L.Yc(900) - my0;
      for (let k = 0; k < 64; k++) {
        const n = k + Math.floor(scroll / (9 * u));
        const w = (0.25 + 0.75 * MG.hash(n * 1.37)) * 60 * u * (MG.hash(n * 3.1) < 0.12 ? 0 : 1);
        const ind = MG.hash(n * 0.71) < 0.4 ? 8 * u : 0;
        c.fillStyle = T.ink(1, 0.5 * ea);
        c.fillRect(mx + ind, my0 + k * (mh / 64), w - ind, Math.max(1, 3 * u));
      }
      const vy = my0 + ((lt * 0.35) % 0.75) * mh;
      c.strokeStyle = T.ink(1, 0.8 * ea);
      c.lineWidth = Math.max(1, 1.2 * u);
      c.strokeRect(mx - 6 * u, vy, 72 * u, mh * 0.2);
      // 아래 탭: 앞 장면에서 만든 문서(brief·tokens)를 이어받아 구현 중
      const by = L.Yc(996);
      T.font(c, 'mono', 400, 11.5 * u, { track: 1 * u });
      let tx2 = m;
      if (!MG.clean) ['brief.md', 'tokens.json', 'app.php ●', 'main.js'].forEach((name, i) => {
        const w = c.measureText(name).width + 24 * u;
        c.fillStyle = T.ink(1, (i === 2 ? 0.45 : 0.12) * ea);
        c.fillRect(tx2, by - 15 * u, w, 22 * u);
        c.fillStyle = T.ink(1, (i === 2 ? 1 : 0.6) * ea);
        c.fillText(name, tx2 + 12 * u, by);
        tx2 += w + 4 * u;
      });
    }

    // R: 우상단 정보
    const ip = tw(lt, 0.42, 0.85, E.lin) * (1 - tw(lt, 1.38, 1.52, E.lin));
    if (ip > 0 && !MG.clean) {
      c.textAlign = 'right';
      const y0 = m + 128 * u;
      T.font(c, 'mono', 500, 12 * u, { track: 1.6 * u });
      c.fillStyle = T.ink(0, 1);
      c.fillText(T.decode('BEYOND TEMPLATES', ip, 81, t), L.W - m, y0);
      T.font(c, 'kr', 500, 21 * u, { track: -0.3 * u });
      c.fillStyle = T.ink(0, ip);
      c.fillText(MG.ov('develop.kr', '형태를 작동하게'), L.W - m, y0 + 34 * u);
      // fuse.lab 사이트 'Beyond Templates' 문구
      T.font(c, 'kr', 500, 17 * u, { track: -0.2 * u });
      c.fillStyle = T.ink(0, ip);
      c.fillText('필요한 화면과 기능을 직접 구현합니다', L.W - m, y0 + 64 * u);
      c.textAlign = 'left';
    }
  }

  function uniforms(lt, t, L) {
    return {
      uU: L.uc,
      uSquash: E.inOut(range(lt, 1.86, 2.2)),
      uBlack: tw(lt, 1.84, 2.14, E.soft),
      uLine: tw(lt, 2.04, 2.22, E.out),
      uDark: MG.dark ? 1 : 0,
    };
  }

  function post(lt) {
    const hit = Math.exp(-lt * 7);
    return { bloomK: 0.4, thresh: 0.95, ca: 0.5 + hit * 1.2, vig: 0.25, hal: 0.2 };
  }

  const fs = `
uniform float uSquash, uBlack, uLine, uDark;
void main(){
  vec2 dp = pix();
  float u = uU;
  float cy = uRes.y*.5;
  float sy = mix(1., .003, uSquash);
  vec2 sp = vec2(dp.x, cy + (dp.y - cy)/sy);
  float inside = step(abs(sp.y - cy), uRes.y*.5);
  vec4 tx = txAt(sp) * inside;
  vec3 blue = hex(36.,67.,224.);
  vec3 bg = blue * (1. + .07*(1. - dp.y/uRes.y) + .06*(vnoise(dp/(320.*u)) - .5));
  float scan = .5 + .5*sin(dp.y*PI/(2.*u));
  bg *= 1. - .045*scan;
  vec3 col = bg * inside * (1. - uBlack);
  col = mix(col, vec3(.52,.64,1.), tx.g * (1. - uBlack));
  float r = tx.r;
  float bd = bayer4(floor(sp/(2.*u)));
  float wv = r > .965 ? 1. : step(bd + .02, r);
  // 어두운 판: 블록과 잔상을 짙은 남색으로 (히어로의 흰 글자가 위에 얹혀도 읽히게)
  col = mix(col, mix(vec3(1.06), hex(10.,13.,58.), uDark), wv);
  col = mix(col, vec3(.85), txAt(dp).b);
  float dy = abs(dp.y - cy);
  col += (vec3(1.)*exp(-dy/(1.3*u))*1.6 + vec3(.5,.65,1.)*exp(-dy/(8.*u))*.25) * uLine;
  fragColor = vec4(col, 1.);
}`;

  MG.beats = MG.beats || [];
  MG.beats.push({ id: 'C', name: 'Develop', dur: DUR, gIn: 0.2, fs, setup, text, uniforms, post });
})();
