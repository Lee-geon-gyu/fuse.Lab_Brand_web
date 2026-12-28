// 포트폴리오 목록·상세가 같이 쓰는 연출
import { createRise } from './flow';
import { pixelSwap } from './pixels';
import { gsap, ScrollTrigger, splitKerned } from './scene';

export const GATE = 'is-pf-intro';
export const below = (element) => element.getBoundingClientRect().top > window.innerHeight;

/**
 * 큰 제목: 흐린 글자가 솟아오른 뒤, 왼쪽에서 오른쪽으로 흰색이 차오르며 첫 줄에서 둘째 줄로 이어짐
 * @param {HTMLElement} title @param {boolean} rise 글자가 솟아오를지 (이미 보이는 화면이면 채우기만)
 */
export function fillTitle(title, { rise = true, ...vars } = {}) {
    const lines = [...title.querySelectorAll('[data-pf-rise]')];
    const words = [...title.querySelectorAll('[data-pf-word]')];
    const dots = title.querySelectorAll('[data-pf-dot]');
    const widths = words.map((word) => [...word.getClientRects()].reduce((sum, rect) => sum + rect.width, 0));
    const total = widths.reduce((sum, width) => sum + width, 0);
    const ink = { at: 0 };
    const paint = () => {
        let left = ink.at * total * 1.12;
        words.forEach((word, i) => {
            word.style.setProperty('--fill', `${Math.min(125, Math.max(0, (left / widths[i]) * 100))}%`);
            left -= widths[i];
        });
    };
    title.classList.add('pf-fill');
    const splits = rise ? words.map((word) => splitKerned(word, { type: 'chars' })) : [];
    // 글자를 나누면 단어 폭이 달라져 뒤 단어가 밀리므로 원래 폭으로 묶어 둠
    splits.forEach((split, i) => (words[i].style.width = `${widths[i]}px`));
    const begin = () => {
        splits.forEach((split) => split.revert());
        words.forEach((word) => (word.style.width = ''));
        gsap.set(lines, { clearProps: 'clipPath' });
        title.classList.add('is-inking');
        paint();
    };
    const timeline = gsap.timeline(vars);
    if (rise) {
        gsap.set(lines, { clipPath: 'inset(-20% -100vw -24% -100vw)' });
        timeline.from(splits.flatMap((split) => split.chars), { yPercent: 135, rotation: 9, transformOrigin: '0% 100%', duration: 0.9, ease: 'expo.out', stagger: 0.018 });
    }

    // 솟아오르지 않으면 바로 채울 준비를 함 (스크롤에 묶인 타임라인은 0초 지점의 call 을 건너뛸 수 있음)
    rise ? timeline.call(begin) : begin();

    return timeline
        .addLabel('ink')
        .to(ink, { at: 1, duration: 2, ease: 'power2.inOut', onUpdate: paint })
        .from(dots, { scale: 0, transformOrigin: '50% 76%', duration: 0.5, ease: 'power3.out', clearProps: 'transform' }, '-=0.3');
}

/** 제목 속 사진 등장: 가운데에서 네모가 커져 옆으로 펼쳐진 뒤 모서리가 둥글어짐. 자리는 처음부터 잡혀 있어 옆 글자가 밀리지 않음 */
export function openPill(pill, vars = {}) {
    const [width, height] = [pill.offsetWidth, pill.offsetHeight];
    const shape = { size: 0, stretch: 0, round: 0 };
    const paint = () => {
        const half = (shape.size * height) / 2;
        const side = (width / 2 - half) * (1 - shape.stretch);
        pill.style.clipPath = `inset(${height / 2 - half}px ${side}px round ${shape.round * half}px)`;
    };
    // 둥근 모서리는 끝날 때까지 clip-path 가 대신함
    pill.style.borderRadius = '0';
    paint();

    return gsap.timeline({ ...vars, onUpdate: paint, onComplete: () => Object.assign(pill.style, { clipPath: '', borderRadius: '' }) })
        .to(shape, { size: 1, duration: 0.55, ease: 'power3.out' })
        .to(shape, { stretch: 1, duration: 0.8, ease: 'power3.inOut' }, 0.2)
        .to(shape, { round: 1, duration: 0.6, ease: 'power2.inOut' }, 0.75)
        .from(pill.querySelector('img'), { scale: 1.5, duration: 1.5, ease: 'expo.out', clearProps: 'transform' }, 0.1);
}

/** 제목 속 사진이 주기적으로 바뀜. 화면 밖에서는 쉼. delay 는 처음 바뀌기까지의 시간(초) */
export function cyclePhoto(pill, urls, delay = 2.4) {
    const image = pill.querySelector('img');
    const original = image.getAttribute('src');
    if (urls.length < 2) {
        return () => {};
    }
    const load = (src) => {
        const next = new Image();
        next.src = src;

        return next.decode().then(() => next, () => null);
    };
    let index = 0;
    let alive = true;
    let swap = null;
    const context = gsap.context(() => {});
    const wait = gsap.delayedCall(delay, () => change()).pause();
    const rest = () => alive && wait.delay(2.4).restart(true).paused(!watcher.isActive);

    const change = async () => {
        const next = await load(urls[index]);
        index = (index + 1) % urls.length;
        if (!alive || !next || !pill.clientWidth) {
            rest();

            return;
        }
        swap = pixelSwap(pill, next);
        context.add(() => gsap.to(swap.state, {
            progress: 1,
            duration: 1.1,
            ease: 'power1.inOut',
            onUpdate: swap.draw,
            onComplete: async () => {
                image.src = next.src;
                // 새 사진이 그려질 준비가 된 뒤에 캔버스를 걷어 깜빡임을 막음
                await image.decode().catch(() => null);
                swap?.destroy();
                swap = null;
                rest();
            },
        }));
    };
    const watcher = ScrollTrigger.create({ trigger: pill, start: 'top bottom', end: 'bottom top', onToggle: (self) => wait.paused(!self.isActive) });
    wait.paused(!watcher.isActive);

    return () => {
        alive = false;
        wait.kill();
        watcher.kill();
        context.revert();
        swap?.destroy();
        image.src = original;
    };
}

/** 하단 CTA: 픽셀 언덕이 떠오르고 테두리가 부서져 기화하며, 제목이 채워짐 */
export function ctaScene(root, gated) {
    const section = root.querySelector('.pf-cta');
    const host = section.querySelector('[data-pf-cta-art]');
    const image = host.querySelector('img');
    const show = () => (image.style.display = '');
    const rise = createRise(host, { trigger: section, pointerArea: section, onLost: show });

    const context = gsap.context(() => {
        if (rise) {
            image.style.display = 'none';
            gsap.to(rise.state, { enter: 1, ease: 'none', scrollTrigger: { trigger: section, start: 'top 80%', end: 'top 15%', scrub: 0.8 } });
        }
        gsap.from(section.querySelector('[data-pf-cta-barcode]'), { clipPath: 'inset(0% 100% 0% 0%)', ease: 'none', scrollTrigger: { trigger: section, start: 'top 60%', end: 'top 10%', scrub: 0.5 } });
        if (!gated && !below(section)) {
            return;
        }
        const title = section.querySelector('[data-pf-cta-title]');
        fillTitle(title, { scrollTrigger: { trigger: title, start: 'top 78%', once: true } })
            .from(title.querySelectorAll('.pf-diamond'), { scale: 0, rotation: -180, duration: 1.3, ease: 'expo.out', stagger: 0.12, clearProps: 'transform' }, 0.25)
            .from(section.querySelector('[data-pf-cta-action]'), { y: 28, opacity: 0, duration: 1, ease: 'expo.out', clearProps: 'transform,opacity' }, 0.6);
    });

    return () => {
        context.revert();
        rise?.destroy();
        show();
    };
}

/**
 * 장면을 모두 시작하고 첫 화면 가림을 걷음. 한 장면이 실패해도 나머지는 살림
 * @param {HTMLElement} root @param {Array<(root: HTMLElement, gated: boolean) => () => void>} scenes
 * @returns {Promise<() => void>} 모두 정리하는 함수
 */
export async function mountScenes(root, scenes) {
    await document.fonts.ready;
    // 첫 화면이 아직 가려져 있을 때만 등장 연출을 함 (이미 보인 화면을 다시 숨기지 않음)
    const html = document.documentElement;
    const gated = html.classList.contains(GATE);
    const cleanups = scenes.map((scene) => {
        try {
            return scene(root, gated);
        } catch (error) {
            console.warn('[stage]', error);

            return () => {};
        }
    });
    html.classList.remove(GATE);
    ScrollTrigger.refresh();

    return () => cleanups.forEach((cleanup) => cleanup());
}
