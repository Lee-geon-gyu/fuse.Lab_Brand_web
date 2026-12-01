/* ?hero=1 : 사이트 최신 히어로(Figma `최종` 319:8685 안의 `Hero 6` 319:8686)에 모션을 얹어 보는 확인용 화면
   - 모션 캔버스를 이미지 상자 자리(264, 121, 1393×755, 모서리 24)에 넣고, 그 위에 히어로 글자를 겹침
   - 히어로 글자는 HTML 이라 모션 결과물에는 들어가지 않음. 위치·크기는 Figma 값, 글꼴은 웹 글꼴로 근사
   - &full=1 : 이미지 상자 대신 모션을 화면 전체(1920×1080, 모서리 없음)에 깔고 그 위에 같은 히어로 글자를 겹침 */
(function () {
  if (!/[?&]hero=1(&|$)/.test(location.search)) return;
  const full = /[?&]full=1(&|$)/.test(location.search);
  const fonts = document.createElement('link');
  fonts.rel = 'stylesheet';
  fonts.href = 'https://fonts.googleapis.com/css2?family=Inter:wght@700&family=Geist:wght@500;700&family=Playfair+Display:ital@1&display=swap';
  document.head.appendChild(fonts);

  const bars = [[0,2],[6,2],[10,1],[14,1],[17,2],[22,2],[28,1],[31,3],[37,2],[41,2],[46,1],[51,3],[56,2],[61,1],[64,2],[69,1],[74,3],[79,1],[83,2],[87,2],[92,1],[97,1],[100,3],[106,3],[111,1],[115,2],[121,3],[126,1],[130,2],[134,2],[139,3],[146,1],[149,1],[153,3],[158,2],[163,1],[168,2],[172,1],[176,1],[179,3],[185,2],[191,2],[195,1],[199,3],[204,1],[208,3],[215,2],[219,1],[223,2],[227,2],[232,3],[239,2]];
  const css = `
    body.heroPv { background: #000; }
    #heroPv { position: fixed; left: 50%; top: 50%; width: 1920px; height: 1080px; transform-origin: 0 0; background: #000; color: #fff; z-index: 1; }
    #heroPv #stage { position: absolute !important; ${full
      ? 'inset: 0 auto auto 0 !important; width: 1920px !important; height: 1080px !important; border-radius: 0;'
      : 'inset: 121px auto auto 264px !important; width: 1393px !important; height: 755px !important; border-radius: 24px;'} }
    #heroPv .ov { position: absolute; pointer-events: none; }
    #heroPv .logo { left: 60px; top: 15px; font: 700 42px/1 Geist, Inter, sans-serif; letter-spacing: -0.035em; }
    #heroPv .nav { top: 29px; font: 500 18px/23px Geist, Inter, sans-serif; }
    #heroPv .ico { top: 30px; width: 22px; height: 22px; }
    #heroPv .rule { left: 80px; top: 616px; width: 1760px; height: 1px; background: rgba(255,255,255,.1); }
    #heroPv .head { left: 80px; top: 630px; font: italic 400 34px/1.1 'Playfair Display', serif; white-space: nowrap; }
    #heroPv .sub { left: 80px; top: 682px; font: 400 14px/21px 'Pretendard Variable', sans-serif; color: rgba(255,255,255,.5); white-space: nowrap; }
    #heroPv .idx { top: 648px; font: 500 11px/15px 'JetBrains Mono', monospace; letter-spacing: .08em; color: rgba(255,255,255,.4); white-space: nowrap; }
    #heroPv .bar { left: 1600px; top: 638px; opacity: .8; }
    #heroPv .scroll { left: 1703px; top: 682px; font: 500 11px/15px 'JetBrains Mono', monospace; letter-spacing: .12em; color: rgba(255,255,255,.4); white-space: nowrap; }
    #heroPv .word { left: 133px; top: 768px; width: 1655px; font: 700 360px/288px Inter, sans-serif; letter-spacing: -0.01em; white-space: nowrap; text-align: center; }
  `;
  const st = document.createElement('style');
  st.textContent = css;
  document.head.appendChild(st);

  const el = document.createElement('div');
  el.id = 'heroPv';
  const nav = [['Home', 684], ['Portfolio', 790], ['Services', 918], ['Why Us', 1048], ['Contact', 1168]]
    .map(([s, x]) => `<div class="ov nav" style="left:${x}px">${s}</div>`).join('');
  const idx = [['01 WEB', 844], ['02 BRAND', 920], ['03 UI/UX', 1012]]
    .map(([s, x]) => `<div class="ov idx" style="left:${x}px">${s}</div>`).join('');
  const bc = `<svg class="ov bar" width="241" height="28" viewBox="0 0 241 28">${bars.map(([x, w]) => `<rect x="${x}" y="0" width="${w}" height="28" fill="#fff"/>`).join('')}</svg>`;
  const user = `<svg class="ov ico" style="left:1776px" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>`;
  const menu = `<svg class="ov ico" style="left:1826px" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>`;
  el.innerHTML = `
    <div class="ov logo">fuse.lab</div>${nav}${user}${menu}
    <div class="ov rule"></div>
    <div class="ov head">From Idea to System.</div>
    <div class="ov sub">아이디어에서 끝나지 않고, 실제로 작동하는 구조까지 만듭니다.</div>
    ${idx}${bc}
    <div class="ov scroll">SCROLL TO EXPLORE</div>
    <div class="ov word">FUSE.LAB</div>`;
  document.body.classList.add('heroPv');
  document.body.appendChild(el);
  // 모션 캔버스를 이미지 상자 자리로 옮김 (글자들보다 아래 층)
  const cv = document.getElementById('stage');
  if (cv) el.insertBefore(cv, el.firstChild);
  function fit() {
    const k = Math.min(innerWidth / 1920, innerHeight / 1080);
    el.style.transform = `scale(${k}) translate(-960px, -540px)`;
  }
  addEventListener('resize', fit);
  fit();
})();
