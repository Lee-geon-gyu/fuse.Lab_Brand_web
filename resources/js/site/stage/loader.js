// 로더: 양옆의 16진수 글자가 흐르다가 100% 에서 가운데로 빨려 들고, 합쳐진 사각형이 열리며 히어로가 나옴
import { gsap, SplitText } from './scene';
import { createVeil } from './veil';

const GLYPHS = '0123456789ABCDEF';
// 시안의 '문자 격자 04' 원문 (59칸 × 26줄, 칸 21px · 줄 26px)
const GRID = [
    '              0   3        D            7',
    '                      F     B          6       6 8C',
    '                     5                            9',
    '                      D       A                CE    E',
    '              5 D    5F  1  B   7      20            4',
    '              1        4               00      8 3   5F',
    '              F                 A      2  3B 6 0  1   5',
    '      2                  7                  C   C',
    '    E   72                                7',
    '                A   C 3     4    9        C     C    3',
    '                B 7 5    B           3    0 1   0    A',
    '                      2       4                5     6',
    '     9    9         7D57 2 E3 C             C   E    D9',
    '              A             A 4 5               0     D',
    '      D       E      F A    9          12       13',
    '                         B             F        3C    0',
    '                     9   5 0           5B      A A',
    '                  5   2     4          08 C0  9 F2',
    '                    4         A C          C      E  4F',
    '              C     81 7 0           3  6       82',
    '    C                6 F 9                     B 9',
    '                      67    2   7          6',
    '                      8     B          8  8    44    A',
    '                    1           2    7  A',
    '                       9',
    '                     2                     7   6 B    A',
];
const STEP = { x: 21, y: 26 };
const COLUMNS = 59;
const BLOCK = STEP.y * GRID.length;
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** 히어로가 보여 줄 준비를 마칠 때까지 (첫 화면 자원·글꼴·모션 iframe). 늦어도 4.5초 */
function heroReady(root) {
    const loaded = document.readyState === 'complete' ? Promise.resolve() : new Promise((resolve) => window.addEventListener('load', resolve, { once: true }));
    const motion = async () => {
        for (let i = 0; i < 40; i++) {
            if (root.querySelector('.hero__frame')?.contentDocument?.querySelector('.ready')) {
                return;
            }
            await wait(100);
        }
    };

    return Promise.race([Promise.all([loaded, document.fonts.ready, motion()]), wait(4500)]);
}

/** 시안의 글자 격자 네 장. 왼쪽 두 장은 180° 돌려 놓고, 왼쪽 위와 오른쪽 아래가 보라 */
function createRain(canvas) {
    const ctx = canvas.getContext('2d');
    const state = { pull: 0, alpha: 0 };
    let cells = [];
    let [width, height] = [0, 0];
    const resize = () => {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        [width, height] = [canvas.clientWidth, canvas.clientHeight];
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        const blocks = [
            { left: width * 0.125 - 515, top: -612, turned: true, purple: true },
            { left: width * 0.875 - 728, top: -612, turned: false, purple: false },
            { left: width * 0.875 - 726, top: 64, turned: false, purple: true },
            { left: width * 0.125 - 515, top: 64, turned: true, purple: false },
        ];
        cells = blocks.flatMap(({ left, top, turned, purple }) => GRID.flatMap((line, row) => [...line].flatMap((glyph, col) => {
            if (glyph === ' ') {
                return [];
            }
            const x = left + ((turned ? COLUMNS - 1 - col : col) + 0.5) * STEP.x;
            const y = top + ((turned ? GRID.length - 1 - row : row) + 0.5) * STEP.y;
            // 같은 열은 같은 빠르기로 떨어짐
            const lane = Math.abs(Math.sin(Math.round(x) * 12.9898) * 43758.5453) % 1;

            return [{ x, y, glyph, turned, purple, speed: 1 + lane * 5, phase: ((row * 7 + col * 13) % 63) / 10 }];
        })));
    };
    const draw = (time) => {
        ctx.clearRect(0, 0, width, height);
        ctx.font = '19px "Geist Mono Variable", monospace';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        for (const cell of cells) {
            if (Math.random() < 0.008) {
                cell.glyph = GLYPHS[Math.floor(Math.random() * 16)];
            }
            const fallen = cell.y + 612 + Math.floor((time - born) * cell.speed) * STEP.y;
            const drop = height / 2 - 612 + (fallen % (BLOCK * 2));
            const pull = Math.min(1, Math.max(0, state.pull * 1.5 - (cell.phase / 6.28) * 0.5)) ** 3;
            const x = cell.x + (width / 2 - cell.x) * pull;
            const y = drop + (height / 2 - drop) * pull;
            const flash = Math.sin(time * 3 + cell.phase) > 0.96 ? 0.6 : 0;
            ctx.globalAlpha = state.alpha * ((cell.purple ? 0.75 : 0.19) + flash * 0.4) * (pull > 0.98 ? 0 : 1);
            ctx.fillStyle = cell.purple ? '#5b18f1' : '#fff';
            ctx.setTransform(canvas.width / width, 0, 0, canvas.height / height, (x * canvas.width) / width, (y * canvas.height) / height);
            ctx.rotate(cell.turned ? Math.PI : 0);
            ctx.scale(1 - pull * 0.6, 1 - pull * 0.6);
            ctx.fillText(cell.glyph, 0, 0);
        }
        ctx.setTransform(canvas.width / width, 0, 0, canvas.height / height, 0, 0);
    };
    const born = gsap.ticker.time;
    resize();
    gsap.ticker.add(draw);
    window.addEventListener('resize', resize);

    return {
        state,
        destroy() {
            gsap.ticker.remove(draw);
            window.removeEventListener('resize', resize);
        },
    };
}

function heroEntrance(root) {
    const split = SplitText.create(root.querySelector('.hero__wordmark'), { type: 'chars' });
    const meta = root.querySelectorAll('.hero__headline, .hero__sub, .hero__index, .hero__barcode, .hero__scroll');

    return gsap.timeline({ onComplete: () => split.revert() })
        .from(root.querySelector('.hero__media'), { scale: 1.3, duration: 2, ease: 'expo.out', clearProps: 'transform' }, 0)
        .fromTo(split.chars, { yPercent: 70, clipPath: 'inset(-10% -12% 105% -12%)' }, { yPercent: 0, clipPath: 'inset(-10% -12% -25% -12%)', duration: 1.3, ease: 'expo.out', stagger: 0.07 }, 0.15)
        .from(root.querySelector('.hero__rule'), { scaleX: 0, transformOrigin: '0 50%', duration: 1.4, ease: 'expo.inOut', clearProps: 'transform' }, 0.2)
        .from(meta, { y: 26, autoAlpha: 0, duration: 0.9, ease: 'power3.out', stagger: 0.08, clearProps: 'all' }, 0.75)
        .from('.site-header', { yPercent: -100, duration: 1, ease: 'expo.out', clearProps: 'transform' }, 0.6);
}

/** 보일지 말지는 layout 머리의 인라인 스크립트가 html.is-intro 로 이미 정해 둠 */
export async function playLoader(root) {
    const html = document.documentElement;
    const loader = root.querySelector('.intro');
    if (!loader || !html.classList.contains('is-intro')) {
        return;
    }
    const count = loader.querySelector('.intro__count');
    const squares = [...loader.querySelectorAll('.intro__bar i')];
    const progress = { value: 0 };
    const paint = () => {
        count.textContent = `${Math.round(progress.value)}%`;
        squares.forEach((square, i) => (square.style.opacity = progress.value / 100 >= (i + 0.5) / squares.length ? 1 : 0.12));
    };
    const rain = createRain(loader.querySelector('.intro__rain'));
    paint();

    // 기다리기 싫은 사람은 휠·클릭·키로 빨리 넘김
    const intro = gsap.timeline()
        .to(rain.state, { alpha: 1, duration: 0.5 }, 0)
        .to(progress, { value: 92, duration: 1.7, ease: 'power1.inOut', onUpdate: paint }, 0);
    const skip = (event) => {
        if (event.type === 'wheel' || event.type === 'touchmove') {
            event.preventDefault();
        }
        intro.timeScale(4);
    };
    const events = ['wheel', 'touchmove', 'pointerdown', 'keydown'];
    events.forEach((name) => window.addEventListener(name, skip, { passive: false }));

    let veil = null;
    try {
        await Promise.all([intro.then(), heroReady(root)]);
        veil = createVeil(loader, { state: { size: 1e5, melt: 2, x: loader.clientWidth / 2, y: loader.clientHeight / 2 }, className: 'stage-canvas--veil', cell: 14 });
        if (veil) {
            loader.style.background = 'none';
        }
        await gsap.timeline()
            .to(progress, { value: 100, duration: 0.3, onUpdate: paint })
            .to(loader.querySelector('.intro__text'), { opacity: 0, y: -14, duration: 0.3 }, '>')
            .to(rain.state, { pull: 1, duration: 0.85, ease: 'power2.in' }, '<')
            .to(squares, { x: (i) => (squares.length / 2 - 0.5 - i) * 32, duration: 0.6, ease: 'power4.inOut', stagger: { each: 0.02, from: 'edges' } }, '<0.05')
            .to(squares, { backgroundColor: '#5b18f1', opacity: 1, '--tone': 1, duration: 0.2 }, '>-0.25')
            .to(squares, { scale: 3.4, rotation: 90, duration: 0.35, ease: 'power3.out' }, '<')
            .to(squares, { scale: 0, rotation: 180, duration: 0.3, ease: 'power3.in' })
            .to(loader.querySelector('.intro__glow'), { opacity: 0, duration: 0.3 }, '<')
            .to(veil ? veil.state : loader, veil ? { clear: 1, duration: 1.1, ease: 'power1.inOut' } : { opacity: 0, duration: 0.6 }, '<0.15')
            .add(heroEntrance(root), '<0.2')
            .call(() => html.classList.remove('is-intro'), null, '<0.95')
            .then();
    } finally {
        events.forEach((name) => window.removeEventListener(name, skip));
        html.classList.remove('is-intro');
        rain.destroy();
        veil?.destroy();
    }
}
