// 로더: 양옆의 16진수 글자가 흐르다가 100% 에서 가운데로 빨려 들고, 합쳐진 사각형에서 픽셀이 번지며 히어로가 열림
import { pixelOpen } from './pixels';
import { gsap, splitKerned } from './scene';

const GLYPHS = '0123456789ABCDEF';
const STEP = { x: 21, y: 26 };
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

/** 16진수 글자가 열마다 다른 빠르기로 흘러내림. 양옆이 빽빽하고 가운데로 갈수록 성김 */
function createRain(canvas) {
    const ctx = canvas.getContext('2d');
    const state = { pull: 0, alpha: 0 };
    let streams = [];
    let glyphs = [];
    let [width, height, rows, left] = [0, 0, 0, 0];
    const pick = () => GLYPHS[Math.floor(Math.random() * 16)];
    const resize = () => {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        [width, height] = [canvas.clientWidth, canvas.clientHeight];
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        const columns = Math.ceil(width / STEP.x);
        rows = Math.ceil(height / STEP.y);
        left = (width - (columns - 1) * STEP.x) / 2;
        glyphs = Array.from({ length: columns * rows }, pick);
        streams = Array.from({ length: columns }, (_, col) => {
            const edge = Math.abs((left + col * STEP.x) / width - 0.5) * 2;
            if (Math.random() > 0.12 + edge * 0.95) {
                return [];
            }
            const speed = 4 + Math.random() * 9;
            const length = 6 + Math.floor(Math.random() * 12);
            const start = Math.floor(Math.random() * (rows + length));
            const purple = Math.random() < 0.55;
            // 줄 중간중간을 비워 빽빽한 세로줄로 보이지 않게 함
            const gaps = Array.from({ length }, (_, i) => i > 0 && Math.random() < 0.35);

            return [{ col, speed, length, start, purple, gaps, phase: Math.random() }];
        }).flat();
    };
    const draw = (time) => {
        ctx.setTransform(canvas.width / width, 0, 0, canvas.height / height, 0, 0);
        ctx.clearRect(0, 0, width, height);
        ctx.font = '19px "JetBrains Mono Variable", monospace';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        for (let i = 0; i < 12; i++) {
            glyphs[Math.floor(Math.random() * glyphs.length)] = pick();
        }
        for (const { col, speed, length, start, purple, gaps, phase } of streams) {
            const head = (start + Math.floor((time - born) * speed)) % (rows + length);
            const pull = Math.min(1, Math.max(0, state.pull * 1.5 - phase * 0.5)) ** 3;
            if (pull > 0.98) {
                continue;
            }
            for (let i = 0; i < length; i++) {
                const row = head - i;
                if (gaps[i] || row < 0 || row >= rows) {
                    continue;
                }
                const [x, y] = [left + col * STEP.x, (row + 0.5) * STEP.y];
                // 가운데 로딩 글자와 막대 자리는 비움
                if (Math.abs(x - width / 2) < 220 && Math.abs(y - height / 2) < 70) {
                    continue;
                }
                const fade = (1 - i / length) ** 1.3;
                ctx.globalAlpha = state.alpha * (i === 0 ? 0.85 : fade * (purple ? 0.9 : 0.32));
                ctx.fillStyle = i === 0 ? '#fff' : purple ? '#5b18f1' : '#fff';
                ctx.fillText(glyphs[col * rows + row], x + (width / 2 - x) * pull, y + (height / 2 - y) * pull);
            }
        }
        ctx.globalAlpha = 1;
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
    const split = splitKerned(root.querySelector('.hero__wordmark'), { type: 'chars' });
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
    const gap = squares[1].offsetLeft - squares[0].offsetLeft;
    const progress = { value: 0 };
    const paint = () => {
        count.textContent = `${Math.round(progress.value)}%`;
        squares.forEach((square, i) => (square.style.opacity = progress.value / 100 >= (i + 0.5) / squares.length ? 1 : 0.12));
    };
    const rain = createRain(loader.querySelector('.intro__rain'));
    paint();
    Promise.race([document.fonts.load('500 16px "JetBrains Mono Variable"'), wait(800)]).catch(() => null).then(() => gsap.to(loader.querySelector('.intro__text'), { opacity: 1, duration: 0.25 }));

    // 기다리기 싫은 사람은 휠·클릭·키로 빨리 넘김
    const intro = gsap.timeline()
        .to(rain.state, { alpha: 1, duration: 0.5 }, 0)
        .to(progress, { value: 92, duration: 1.7, ease: 'power1.inOut', onUpdate: paint }, 0);
    const skip = (event) => {
        // Tab 은 가려진 헤더를 초점이 지나가 버리므로 막음
        if (event.type === 'wheel' || event.type === 'touchmove' || event.key === 'Tab') {
            event.preventDefault();
        }
        intro.timeScale(4);
    };
    const events = ['wheel', 'touchmove', 'pointerdown', 'keydown'];
    events.forEach((name) => window.addEventListener(name, skip, { passive: false }));

    let opening = null;
    try {
        await Promise.all([intro.then(), heroReady(root)]);
        await gsap.timeline()
            .to(progress, { value: 100, duration: 0.3, onUpdate: paint })
            .to(loader.querySelector('.intro__text'), { opacity: 0, y: -14, duration: 0.3 }, '>')
            .to(rain.state, { pull: 1, duration: 0.85, ease: 'power2.in' }, '<')
            .to(squares, { x: (i) => (squares.length / 2 - 0.5 - i) * gap, duration: 0.6, ease: 'power4.inOut', stagger: { each: 0.02, from: 'edges' } }, '<0.05')
            .to(squares, { backgroundColor: '#5b18f1', opacity: 1, duration: 0.25 }, '>-0.3')
            .to(loader.querySelector('.intro__glow'), { opacity: 0, duration: 0.3 }, '<')
            .then();

        opening = pixelOpen(loader, squares[0].getBoundingClientRect());
        loader.style.background = 'none';
        loader.querySelector('.intro__center').style.visibility = 'hidden';
        await gsap.timeline()
            .to(opening.state, { progress: 1, duration: 1.3, ease: 'power1.in', onUpdate: opening.draw }, 0)
            .add(heroEntrance(root), 0.35)
            .call(() => html.classList.remove('is-intro'), null, 1.32)
            .then();
    } finally {
        events.forEach((name) => window.removeEventListener(name, skip));
        html.classList.remove('is-intro');
        rain.destroy();
        opening?.destroy();
    }
}
