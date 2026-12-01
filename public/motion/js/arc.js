/* dither — 디더판 구성표 (story 판의 기승전결을 그대로 따르고 05 Build 의 LIVE 구간만 늘림)
   장면 코드: Plan·Build·Fuse 는 이 폴더 js/ 의 사본, 나머지는 상위 폴더 js/ 를 그대로 씀
   warp: [새 시간, 원래 장면 시간] 쌍. 사이는 직선으로 이음 (기울기 < 1 이면 느리게, > 1 이면 빠르게)
   hits.at 은 원래 장면 시간 기준 */
(function () {
  const MG = window.MG;
  const ARC = [
    // 기 — 느리게 연다. 커서가 오래 깜빡이고, 별이 태어난 뒤 질문 셋이 하나씩 떠오름
    { id: 'A', role: '기', dur: 4.0, warp: [[0, 0], [1.5, 0.86], [3.5, 2.12], [4.0, 2.5]], hits: [{ at: 0.86, amp: 4 }], gIn: 0 },
    // 승 — 컷이 점점 짧아짐 (2.2 → 2.0 → 1.5초). 하프톤 점 확대로 이어지는 Develop 컷은 글리치를 약하게
    { id: 'A2', role: '승', dur: 2.2, warp: [[0, 0], [2.2, 2.0]], hits: [], gIn: 0 },
    { id: 'B', role: '승', dur: 2.0, warp: [[0, 0], [2.0, 3.0]], hits: [], gIn: 0.2 },
    { id: 'C', role: '승', dur: 1.5, warp: [[0, 0], [1.5, 2.3]], hits: [], gIn: 0.2 },
    // 전 — 빌드 로그까지는 1.3배 빠르게, LIVE 부터는 제 속도로 약 1.8초 보여 줌 (상태 줄 → 국문 문구 → 점검 목록 → 색 사선)
    //      꺼지고 나면 빛 한 줄만 0.7초 멈춤. 장면 코드의 원래 길이는 4.2초 (dither/js/beat-c2-build.js 의 HOLD)
    { id: 'C2', role: '전', dur: 4.55, warp: [[0, 0], [1.3, 1.69], [3.31, 3.7], [3.85, 4.0], [4.55, 4.2]], hits: [{ at: 1.68, amp: 7 }], gIn: 0.5 },
    // 전 — 그 한 줄이 천천히 행성의 지평선으로 휘며 크기가 확 바뀜. 글리치 없이 조용히 들어감
    { id: 'D', role: '전', dur: 3.4, warp: [[0, 0], [3.4, 2.6]], hits: [], gIn: 0 },
    // 결 — 회로가 모여 섬광, 로고 자리와 마무리 문구를 오래 두고 천천히 사라짐
    { id: 'E', role: '결', dur: 5.6, warp: [[0, 0], [1.1, 1.1], [4.3, 3.45], [5.6, 4.4]], hits: [], gIn: 0.15 },
  ];
  MG.arc = ARC;
  // 문구 사슬 (생각 → 계획 → 형태 → 코드 → 서비스) 과 반전 문구, 마무리 문구 — story 판과 같음
  MG.over = Object.assign(MG.over || {}, {
    'design.kr1': '계획을 형태로,',
    'develop.kr': '형태를 코드로',
    'build.kr': '코드를 서비스로',
    'operate.en1': 'Launch is',
    'operate.en2': 'day one.',
    'operate.kr': '출시한 날부터, 함께 운영합니다',
    'fuse.en': 'FROM IDEA TO SYSTEM.',
    'fuse.punch': 5,
  });
  (MG.beats || []).forEach((b) => {
    const a = ARC.find((x) => x.id === b.id);
    if (!a) return;
    // 구성표의 마지막 원래 시간은 장면 코드의 길이와 같아야 끝부분까지 재생됨
    if (Math.abs(a.warp[a.warp.length - 1][1] - b.dur) > 1e-6) console.warn('warp 끝과 장면 길이가 다름', b.id, b.dur);
    b.origDur = b.dur;
    b.dur = a.dur;
    b.warp = a.warp;
    b.hits = a.hits;
    b.gIn = a.gIn;
    b.role = a.role;
  });
})();
