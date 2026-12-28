// 히어로 → 슬로건
import { createDotField, dotState } from './dots';
import { gsap, lazyMount, splitKerned, SplitText, stuck, WIDE } from './scene';
import { createVeil } from './veil';

// 장막이 걷히는 스크롤 길이 (화면 높이 비율). home-motion.css .slogan 의 47vh 와 같은 값
const REVEAL = 0.47;

/** 히어로: 멈춰 선 채 글자가 갈라지고, 마침표가 보라 사각형으로 자라 화면을 삼킨 뒤 픽셀로 흩어지며 슬로건을 드러냄 */
export function heroScene(root) {
    const hero = root.querySelector('.hero');
    const stage = hero.querySelector('.hero__stage');
    const wordmark = hero.querySelector('.hero__wordmark');
    const media = hero.querySelector('.hero__media');
    const mm = gsap.matchMedia();

    mm.add(WIDE, () => {
        const split = splitKerned(wordmark, { type: 'chars', charsClass: 'hero__char' });
        const veil = createVeil(stage, { trigger: hero, className: 'stage-canvas--veil' });
        const at = Math.max(0, split.chars.findIndex((char) => char.textContent === '.'));
        const dot = split.chars[at];

        const place = () => {
            const [box, base] = [dot.getBoundingClientRect(), stage.getBoundingClientRect()];
            const size = parseFloat(getComputedStyle(wordmark).fontSize);
            const ctx = document.createElement('canvas').getContext('2d');
            ctx.font = `700 ${size}px ${getComputedStyle(wordmark).fontFamily}`;
            const ink = ctx.measureText('.');
            const line = ctx.measureText('F');
            const half = (ink.actualBoundingBoxRight + ink.actualBoundingBoxLeft) / 2;
            // 글줄 상자 가운데를 기준으로 글꼴의 밑줄(baseline) 위치를 구함
            const baseline = box.top - base.top + box.height / 2 + (line.fontBoundingBoxAscent - line.fontBoundingBoxDescent) / 2;

            return { x: box.left - base.left + (ink.actualBoundingBoxRight - ink.actualBoundingBoxLeft) / 2, y: baseline - ink.actualBoundingBoxAscent / 2, half };
        };

        const timeline = gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { ...stuck(hero, stage), scrub: 0.6, onUpdate: (self) => hero.toggleAttribute('data-covered', self.progress > 0.45) } });
        const meta = hero.querySelectorAll('.hero__headline, .hero__sub, .hero__index, .hero__barcode, .hero__scroll');
        timeline
            .to(meta, { y: -46, opacity: 0, stagger: 0.02, duration: 0.18, ease: 'power2.in' }, 0)
            .to(hero.querySelector('.hero__rule'), { scaleX: 0, transformOrigin: '100% 50%', duration: 0.25, ease: 'power2.in' }, 0)
            .to(media, { scale: 1.3, duration: 0.6, ease: 'power1.in' }, 0)
            .to(split.chars.slice(0, at), { x: (i) => -(at - i) * window.innerWidth * 0.055, rotation: (i) => -(at - i) * 2.5, duration: 0.5, ease: 'power2.in' }, 0.08)
            .to(split.chars.slice(at + 1), { x: (i) => (i + 1) * window.innerWidth * 0.07, rotation: (i) => (i + 1) * 3, duration: 0.5, ease: 'power2.in' }, 0.08);
        if (veil) {
            timeline
                .set(veil.state, { x: () => place().x, y: () => place().y, size: () => place().half }, 0.1)
                .set(dot, { opacity: 0 }, 0.1)
                .fromTo(veil.state, { size: () => place().half }, { size: () => Math.max(stage.offsetWidth, stage.offsetHeight) * 1.5 + 260, angle: 1.2, duration: 0.52, ease: 'power4.in', immediateRender: false }, 0.1)
                // 다 덮인 순간 히어로를 비워 장막 뒤에 슬로건만 남김
                .set([media, wordmark, hero.querySelector('.hero__meta')], { visibility: 'hidden' }, 0.615)
                .set(hero, { backgroundColor: 'transparent', pointerEvents: 'none' }, 0.615)
                .to(veil.state, { clear: 1, duration: 0.34 }, 0.62)
                .to({}, { duration: 0.04 }, 0.96);
        }

        return () => {
            hero.removeAttribute('data-covered');
            veil?.destroy();
            split.revert();
        };
    });
    mm.add('(max-width: 1023.98px)', () => {
        gsap.to(media, { yPercent: 14, ease: 'none', scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } });
        gsap.to(wordmark, { xPercent: -14, ease: 'none', scrollTrigger: { trigger: hero, start: '35% top', end: 'bottom top', scrub: true } });
    });

    return () => mm.revert();
}

/** 글자 상자가 아니라 실제로 칠해진 마침표의 중심 (base 왼쪽 위 기준 px) */
function glyphCenter(element, base) {
    const style = getComputedStyle(element);
    const ctx = document.createElement('canvas').getContext('2d');
    ctx.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
    const ink = ctx.measureText(element.textContent);
    const [box, origin] = [element.getBoundingClientRect(), base.getBoundingClientRect()];
    const baseline = box.top + (box.height - ink.fontBoundingBoxAscent - ink.fontBoundingBoxDescent) / 2 + ink.fontBoundingBoxAscent;

    return {
        x: box.left - origin.left + (ink.actualBoundingBoxRight - ink.actualBoundingBoxLeft) / 2,
        y: baseline - origin.top - (ink.actualBoundingBoxAscent - ink.actualBoundingBoxDescent) / 2,
    };
}

/** 슬로건: 스크롤에 맞춰 글자가 켜지고, 흩어진 점이 마지막 마침표로 모여듦 */
export function sloganScene(root, scatter) {
    const section = root.querySelector('.slogan');
    const stage = section.querySelector('.slogan__stage');
    const canvas = section.querySelector('.slogan__dots');
    const art = section.querySelector('.slogan__art');
    const period = section.querySelector('.slogan__dot');
    const mm = gsap.matchMedia();

    mm.add({ wide: WIDE, all: 'all' }, (context) => {
        const { wide } = context.conditions;
        const split = SplitText.create(section.querySelectorAll('.slogan__text > span:not(.slogan__art):not(.slogan__dot)'), { type: 'words,chars', aria: 'none' });
        const state = dotState({ gather: 0, spread: 380, shimmer: 0.3, force: 70, reach: 150, float: 26 });
        // 글자·이미지·마침표를 읽는 순서대로 하나씩 켬
        const order = [...split.chars, art, period].sort((a, b) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
        gsap.set(order, { opacity: 0.22 });

        const unmount = lazyMount(section, () => createDotField(stage, {
            state,
            trigger: section,
            className: 'stage-canvas--back',
            onLost: () => (canvas.style.visibility = ''),
            build({ width, height }) {
                const goal = glyphCenter(period, stage);

                // 마침표 안으로 빨려 들어가며 사라짐
                return scatter(width, height, 3).map((dot) => ({ ...dot, x2: goal.x, y2: goal.y, r2: 0 }));
            },
        }), () => (canvas.style.visibility = 'hidden'));

        const held = (ratio) => Math.max(0, stage.offsetHeight - window.innerHeight) + window.innerHeight * ratio;
        const entry = wide
            ? { start: () => `top+=${held(0)} top`, end: () => `top+=${held(REVEAL)} top`, invalidateOnRefresh: true }
            : { start: 'top 85%', end: 'top 15%' };
        gsap.timeline({ scrollTrigger: { trigger: section, scrub: 0.6, ...entry }, defaults: { ease: 'none' } })
            .to(state, { gather: 1, duration: 1 }, 0)
            .from(art, { scale: 0, rotation: -140, duration: 0.7, ease: 'back.out(1.4)' }, 0.1);
        // 점마다 떠오르는 빠르기가 달라 깊이가 생김
        gsap.to(state, { rise: -170, ease: 'none', scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom top', scrub: 0.8 } });

        const timeline = gsap.timeline({
            defaults: { ease: 'none' },
            scrollTrigger: wide ? { ...stuck(section, stage), start: () => `top+=${held(REVEAL)} top`, scrub: 0.5 } : { trigger: stage, start: 'top 55%', end: 'bottom 55%', scrub: 0.5 },
        });
        timeline
            .to(order, { opacity: 1, duration: 0.1, stagger: { amount: 0.72 } }, 0.02)
            .to(state, { morph: 1, duration: 0.46, ease: 'power1.in' }, 0.4)
            // 다 모인 뒤 문장을 잠시 그대로 보여 줌
            .set({}, {}, 1.02);

        return () => {
            unmount();
            canvas.style.visibility = '';
            split.revert();
        };
    });

    return () => mm.revert();
}
