// 포트폴리오 목록 연출. site/portfolio.js 가 목록 화면에서만 불러옴
import { createShapes } from './flow';
import { pixelReveal } from './pixels';
import { below, ctaScene, cyclePhoto, fillTitle, mountScenes } from './portfolio-shared';
import { gsap, revealHeadings, ScrollTrigger } from './scene';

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

/** 히어로 알약 사진: 목록에 나온 포트폴리오 썸네일을 돌림 */
const pillScene = (root, gated) => cyclePhoto(root.querySelector('[data-pf-pill]'), [...root.querySelectorAll('.pf-tile-thumb img')].slice(0, 9).map((thumb) => thumb.src), gated ? 4.2 : 2.4);

function headingScene(root, gated) {
    const heading = root.querySelector('[data-pf-list-title]');
    const context = gsap.context(() => (gated || below(heading)) && revealHeadings(root, '[data-pf-list-title]', '[data-pf-list-sub]'));

    return () => context.revert();
}

/** @param {HTMLElement} root 목록 화면 전체 */
export const mountPortfolio = (root) => mountScenes(root, [heroScene, pillScene, marqueeScene, tileScene, ctaScene, headingScene]);
