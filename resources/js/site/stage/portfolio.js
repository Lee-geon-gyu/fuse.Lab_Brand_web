// 포트폴리오 목록 연출. site/portfolio.js 가 목록 화면에서만 불러옴
import { createRise, createShapes } from './flow';
import { pixelReveal, pixelSwap } from './pixels';
import { gsap, revealHeadings, ScrollTrigger, splitKerned } from './scene';

const GATE = 'is-pf-intro';
const below = (element) => element.getBoundingClientRect().top > window.innerHeight;

/**
 * 큰 제목: 흐린 글자가 솟아오른 뒤, 왼쪽에서 오른쪽으로 흰색이 차오르며 첫 줄에서 둘째 줄로 이어짐
 * @param {HTMLElement} title @param {boolean} rise 글자가 솟아오를지 (이미 보이는 화면이면 채우기만)
 */
function fillTitle(title, { rise = true, ...vars } = {}) {
    const lines = [...title.querySelectorAll('[data-pf-rise]')];
    const words = [...title.querySelectorAll('[data-pf-word]')];
    const dots = title.querySelectorAll('[data-pf-dot]');
    const widths = words.map((word) => word.getBoundingClientRect().width);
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

    return timeline
        .call(begin)
        .addLabel('ink')
        .to(ink, { at: 1, duration: 2, ease: 'power2.inOut', onUpdate: paint })
        .from(dots, { scale: 0, rotation: -180, duration: 0.8, ease: 'back.out(2.5)', clearProps: 'transform' }, '-=0.45');
}

/** 히어로: 파티클이 물결 → 작업 화면 카드 → 마름모로 모양을 바꾸며 이어지고, 제목이 채워짐 */
function heroScene(root, gated) {
    const section = root.querySelector('[data-pf-hero]');
    const host = section.querySelector('[data-pf-hero-field]');
    const image = host.querySelector('img');
    const title = section.querySelector('[data-pf-hero-title]');
    const show = () => (image.style.visibility = '');
    const shapes = createShapes(host, { trigger: section, pointerArea: section, onLost: show });

    const context = gsap.context(() => {
        const timeline = fillTitle(title, { rise: gated, delay: 0.1 });
        if (gated) {
            const pill = title.querySelector('[data-pf-pill]');
            timeline
                .from(pill, { width: 0, duration: 1.3, ease: 'expo.inOut', clearProps: 'width' }, 0.15)
                .from(pill.querySelector('img'), { scale: 1.5, duration: 1.8, ease: 'expo.out', clearProps: 'transform' }, 0.5)
                .from(section.querySelector('[data-pf-hero-foot]').children, { y: 28, opacity: 0, duration: 1, ease: 'expo.out', stagger: 0.12, clearProps: 'transform,opacity' }, 0.7);
        }
        const scrollTrigger = { trigger: section, start: 'top top', end: 'bottom top', scrub: 0.6 };
        const [first, second] = title.querySelectorAll('[data-pf-rise]');
        gsap.to(first, { xPercent: -7, ease: 'none', scrollTrigger });
        gsap.to(second, { xPercent: 7, ease: 'none', scrollTrigger: { ...scrollTrigger } });
        if (!shapes) {
            return;
        }
        image.style.visibility = 'hidden';
        const { state } = shapes;
        gsap.to(state, { enter: 1, duration: 2.4, ease: 'power2.out' });
        gsap.to(state, { leave: 1, ease: 'none', scrollTrigger: { ...scrollTrigger, start: '30% top' } });
        const loop = gsap.timeline({ repeat: -1, delay: 1.2 });
        [[0, 1], [1, 2], [2, 0]].forEach(([from, to]) => {
            loop.set(state, { from, to, mix: 0 }).to(state, { mix: 1, duration: 1.9, ease: 'power2.inOut' }, '+=2.6');
        });
    });

    return () => {
        context.revert();
        shapes?.destroy();
        show();
    };
}

/** 제목 속 사진: 목록에 나온 포트폴리오 썸네일로 주기적으로 바뀜. 화면 밖에서는 쉼 */
function pillScene(root, gated) {
    const pill = root.querySelector('[data-pf-pill]');
    const image = pill.querySelector('img');
    const original = image.getAttribute('src');
    const urls = [...root.querySelectorAll('.pf-tile-thumb img')].slice(0, 9).map((thumb) => thumb.src);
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
    const wait = gsap.delayedCall(gated ? 4.2 : 2.4, () => change()).pause();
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

/** 마퀴: 흐름은 Swiper 가 맡고, 여기서는 스크롤 속도만큼 글자를 기울임 */
function marqueeScene(root) {
    const section = root.querySelector('.pf-marquee');
    if (!section) {
        return () => {};
    }
    const context = gsap.context(() => {
        const skew = gsap.quickTo(section.querySelectorAll('.swiper-slide'), 'skewX', { duration: 0.5, ease: 'power3' });
        const clamp = gsap.utils.clamp(-10, 10);
        const calm = gsap.delayedCall(0.12, () => skew(0)).pause();
        ScrollTrigger.create({
            trigger: section,
            start: 'top bottom',
            end: 'bottom top',
            onUpdate: (self) => {
                skew(clamp(self.getVelocity() / -260));
                calm.restart(true);
            },
        });
    });

    return () => context.revert();
}

/** 타일: 아래 모서리에서 보라 픽셀이 번지며 사진이 드러남. 더보기로 붙은 타일도 같음 */
function tileScene(root, gated) {
    const grid = root.querySelector('[data-pf-grid]');
    const veils = new Set();
    const context = gsap.context(() => {});

    const prepare = (tile) => {
        const thumb = tile.querySelector('.pf-tile-thumb');
        const image = thumb.querySelector('img');
        const caption = thumb.nextElementSibling;
        const column = (tile.offsetLeft - grid.offsetLeft) / grid.offsetWidth;
        gsap.set([thumb, caption], { visibility: 'hidden' });

        const play = () => {
            const veil = pixelReveal(thumb, column > 0.5);
            veils.add(veil);
            veil.draw();
            // 둥근 모서리에 사진이 가는 선으로 비치지 않게 등장하는 동안만 가장자리를 잘라 둠
            gsap.set(thumb, { visibility: 'visible', clipPath: `inset(1.5px round ${getComputedStyle(thumb).borderRadius})` });
            gsap.set(caption, { visibility: 'visible' });
            const timeline = gsap.timeline()
                .to(veil.state, { progress: 1, duration: 1.3, ease: 'power1.inOut', onUpdate: veil.draw, onComplete: () => {
                    veil.destroy();
                    veils.delete(veil);
                    gsap.set(thumb, { clearProps: 'clipPath,visibility' });
                } }, 0)
                .from(thumb.querySelector('.pf-tile-chip'), { opacity: 0, duration: 0.5, clearProps: 'opacity' }, 0.9)
                .from(caption, { y: 20, opacity: 0, duration: 0.9, ease: 'expo.out', clearProps: 'all' }, 0.6);
            if (image) {
                timeline.from(image, { scale: 1.25, duration: 1.8, ease: 'expo.out', clearProps: 'transform' }, 0.15);
            }
        };
        ScrollTrigger.create({
            trigger: thumb,
            start: 'top 88%',
            once: true,
            onEnter: async () => {
                if (image) {
                    image.loading = 'eager';
                    // 사진이 늦거나 깨져도 타일은 나타나야 함
                    await Promise.race([image.decode().catch(() => null), new Promise((resolve) => setTimeout(resolve, 2500))]);
                }
                context.add(() => gsap.delayedCall(column * 0.35, () => context.add(play)));
            },
        });
    };

    // 이미 지나친 타일과, 먼저 그려져 보이고 있는 타일은 그대로 둠
    const waiting = [...grid.querySelectorAll('[data-pf-tile]')].filter((tile) => below(tile) || (gated && tile.getBoundingClientRect().bottom > 0));
    context.add(() => waiting.forEach(prepare));
    const added = (event) => {
        context.add(() => event.detail.forEach(prepare));
        requestAnimationFrame(() => ScrollTrigger.refresh());
    };
    root.addEventListener('portfolio-added', added);

    return () => {
        root.removeEventListener('portfolio-added', added);
        context.revert();
        veils.forEach((veil) => veil.destroy());
    };
}

/** 하단 CTA: 픽셀 언덕이 떠오르고 테두리가 부서져 기화하며, 제목이 채워짐 */
function ctaScene(root, gated) {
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

/** @param {HTMLElement} root 목록 화면 전체 @returns {Promise<() => void>} 모두 정리하는 함수 */
export async function mountPortfolio(root) {
    await document.fonts.ready;
    // 첫 화면이 아직 가려져 있을 때만 등장 연출을 함 (이미 보인 화면을 다시 숨기지 않음)
    const html = document.documentElement;
    const gated = html.classList.contains(GATE);
    const cleanups = [heroScene, pillScene, marqueeScene, tileScene, ctaScene].map((scene) => {
        try {
            return scene(root, gated);
        } catch (error) {
            console.warn('[stage]', error);

            return () => {};
        }
    });
    const heading = root.querySelector('[data-pf-list-title]');
    const headings = gsap.context(() => (gated || below(heading)) && revealHeadings(root, '[data-pf-list-title]', '[data-pf-list-sub]'));
    html.classList.remove(GATE);
    ScrollTrigger.refresh();

    return () => {
        cleanups.forEach((cleanup) => cleanup());
        headings.revert();
    };
}
