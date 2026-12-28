// 장면들이 같이 쓰는 도우미: 화면 조건, 고정(sticky) 구간 계산, 늦은 생성, 제목 등장
import { SplitText } from 'gsap/SplitText';
import { gsap, ScrollTrigger } from '../../lib/motion';

gsap.registerPlugin(SplitText);

// home-motion.css 의 sticky 조건과 같은 값
export const WIDE = '(min-width: 1024px) and (min-height: 640px)';
export const NARROW = '(max-width: 1023.98px), (max-height: 639.98px)';

/** section 안에서 stage 가 sticky 로 멈춰 있는 동안의 스크롤 구간 */
export const stuck = (section, stage) => ({
    trigger: section,
    start: () => `top+=${Math.max(0, stage.offsetHeight - window.innerHeight)} top`,
    end: 'bottom bottom',
    invalidateOnRefresh: true,
});

/** 화면에 가까워졌을 때 한 번만 만들고, 정리할 때 함께 없앰 */
export function lazyMount(trigger, create, onReady) {
    const controller = new AbortController();
    let made = null;
    let started = false;
    const watcher = ScrollTrigger.create({
        trigger,
        start: 'top bottom+=900',
        end: 'bottom top-=900',
        onToggle: (self) => self.isActive && mount(),
    });
    async function mount() {
        if (started) {
            return;
        }
        started = true;
        const result = await create(controller.signal);
        if (controller.signal.aborted) {
            result?.destroy();

            return;
        }
        made = result;
        if (result) {
            onReady?.(result);
        }
    }
    if (watcher.isActive) {
        mount();
    }

    return () => {
        controller.abort();
        watcher.kill();
        made?.destroy();
    };
}

/** 글자를 나누면 사라지는 커닝을 여백으로 되살림. 되돌릴 때(revert) 자간이 변해 보이지 않음 */
export function splitKerned(element, options) {
    const origin = [];
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    const range = document.createRange();
    while (walker.nextNode()) {
        let at = 0;
        for (const letter of walker.currentNode.data) {
            range.setStart(walker.currentNode, at);
            range.setEnd(walker.currentNode, (at += letter.length));
            if (letter.trim()) {
                origin.push(range.getBoundingClientRect().left);
            }
        }
    }
    const split = SplitText.create(element, options);
    const boxes = split.chars.map((char) => char.getBoundingClientRect());
    if (boxes.length === origin.length) {
        const size = parseFloat(getComputedStyle(element).fontSize);
        let before = 0;
        split.chars.forEach((char, i) => {
            const gap = origin[i] - boxes[i].left;
            char.style.marginLeft = `${(gap - before) / size}em`;
            before = gap;
            // 줄 끝에서 여백 합을 상쇄해 줄 폭을 지킴 (가운데 정렬이 밀리지 않게)
            if (i === boxes.length - 1 || boxes[i + 1].left < boxes[i].left) {
                char.style.marginRight = `${-gap / size}em`;
                before = 0;
            }
        });
    }

    return split;
}

/** 섹션 큰 제목·이탤릭 부제: 글자가 줄 아래에서 솟아오름 */
export function revealHeadings(root, titles = '.home-title', subs = '.home-sub') {
    root.querySelectorAll(titles).forEach((title) => {
        const split = splitKerned(title, { type: 'lines,chars', mask: 'lines' });
        const sub = title.parentElement.querySelector(subs);
        const timeline = gsap.timeline({
            scrollTrigger: { trigger: title, start: 'top 88%', once: true },
            onComplete: () => split.revert(),
        });
        timeline.from(split.chars, { yPercent: 115, rotation: 9, transformOrigin: '0% 100%', duration: 1.1, ease: 'expo.out', stagger: 0.045 });
        if (sub) {
            timeline.from(sub, { clipPath: 'inset(-20% 100% -20% 0%)', x: -28, duration: 1.1, ease: 'expo.out', clearProps: 'clipPath,transform' }, 0.3);
        }
    });
}

export { gsap, ScrollTrigger, SplitText };
