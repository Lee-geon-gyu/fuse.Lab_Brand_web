// 기술 스택 · 팀 · 가이드라인 · 디더 격자 · 문의
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';
import { createDotField, dotsFromImages, dotState, loadDots } from './dots';
import { pixelFill } from './pixels';
import { gsap, lazyMount, ScrollTrigger, stuck, WIDE } from './scene';

gsap.registerPlugin(DrawSVGPlugin);

/** 바코드: 솟아오른 뒤 스크롤한 만큼 왼쪽부터 밝게 참 */
function wave(bars) {
    gsap.to(bars, { backgroundColor: '#e6e6e6', ease: 'none', duration: 0.2, stagger: { amount: 1 }, scrollTrigger: { trigger: bars[0], start: 'top 82%', end: 'top 22%', scrub: 0.5 } });
    gsap.from(bars, { scaleY: 0, duration: 0.7, ease: 'back.out(2.5)', stagger: { each: 0.025, from: 'random' }, scrollTrigger: { trigger: bars[0], start: 'top 90%', once: true } });
}

/** 기술 스택: 줄은 Swiper 가 흘리고, 여기서는 스크롤 속도만큼 아이콘을 기울임 */
export function techScene(root) {
    const section = root.querySelector('.tech');
    const context = gsap.context(() => {
        const icons = section.querySelectorAll('.tech__card img');
        const skew = gsap.quickTo(icons, 'skewX', { duration: 0.5, ease: 'power3' });
        const clamp = gsap.utils.clamp(-4, 4);
        const calm = gsap.delayedCall(0.12, () => skew(0)).pause();
        ScrollTrigger.create({
            trigger: section,
            start: 'top bottom',
            end: 'bottom top',
            onUpdate: (self) => {
                skew(clamp(self.getVelocity() / -700));
                calm.restart(true);
            },
        });
        gsap.fromTo(section.querySelector('.tech__deco img'), { xPercent: 40 }, { xPercent: -330, ease: 'none', scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom top', scrub: 0.8 } });
        wave(section.querySelectorAll('.tech__bars i'));
    });

    return () => context.revert();
}

/** 면으로 된 글씨를 펜 경로가 지나간 자리만 보여 주며 씀. 획마다 길이에 맞춰 시간을 나누고, 다 쓰면 원본만 남김 */
function writeWithPen(timeline, shape, mask) {
    const pens = [...mask.querySelectorAll('path')];
    const lengths = pens.map((pen) => pen.getTotalLength() + 60);
    const total = lengths.reduce((sum, length) => sum + length, 0);
    shape.setAttribute('mask', `url(#${mask.id})`);
    gsap.set(pens, { drawSVG: '0%' });
    let at = 0;
    pens.forEach((pen, i) => {
        const duration = (lengths[i] / total) * 3;
        timeline.to(pen, { drawSVG: '100%', duration, ease: 'sine.inOut' }, at);
        at += duration;
    });
    timeline.call(() => shape.removeAttribute('mask'), null, at);
}

/** 팀: 점으로 된 지평선이 떠오르고 서명이 써짐 */
export function teamScene(root) {
    const section = root.querySelector('.team');
    const eclipse = section.querySelector('.team__eclipse');
    const state = dotState({ gather: 0, spread: 160, shimmer: 0.45, force: 80, reach: 170, driftY: 560 });
    const unmount = lazyMount(section, (signal) => dotsFromImages(section, [eclipse], { state, signal, className: 'stage-canvas--back' }));
    const controller = new AbortController();

    const context = gsap.context((self) => {
        gsap.to(state, { gather: 1, ease: 'none', scrollTrigger: { trigger: section, start: 'top 85%', end: 'top 5%', scrub: 0.8 } });
        const members = [...section.querySelectorAll('.member')];
        members.forEach((member, i) => {
            // 한 줄에 나란히 있으면 앞사람 바코드가 다 찬 뒤 다음 사람 차례
            const turn = member.offsetTop === members[0].offsetTop ? i * 0.75 : 0;
            const timeline = gsap.timeline({ scrollTrigger: { trigger: member, start: 'top 72%', once: true }, delay: i * 0.18 });
            timeline
                .from(member.querySelectorAll('.member__meta, .member__name, .member__desc'), { y: 34, opacity: 0, duration: 1, ease: 'expo.out', stagger: 0.09 }, 0.25)
                .fromTo(member.querySelector('.home-bars'), { '--lit': '0%' }, { '--lit': '100%', duration: 0.9, ease: 'power1.inOut' }, 0.5 + turn);
            const image = member.querySelector('.member__sign');
            gsap.set(image, { clipPath: 'inset(-20% 100% -20% -10%)' });
            // 선으로 된 서명은 획을, 면으로 된 서명은 파일에 넣어 둔 펜 경로(mask)를 따라 그림. 둘 다 없으면 왼쪽부터 닦아 내듯 보여 줌
            fetch(image.src, { signal: controller.signal }).then((res) => res.text()).then((text) => {
                const svg = new DOMParser().parseFromString(text, 'image/svg+xml').documentElement;
                const mask = svg.querySelector('mask');
                const filled = svg.querySelector('path[fill]:not([fill="none"])');
                if (mask ? !filled : filled || !svg.querySelector('path[stroke]')) {
                    throw new Error('filled');
                }
                svg.setAttribute('class', image.getAttribute('class'));
                svg.setAttribute('style', image.getAttribute('style').replace(/clip-path:[^;]+;?/, ''));
                svg.setAttribute('aria-hidden', 'true');
                self.add(() => {
                    image.replaceWith(svg);
                    if (mask) {
                        writeWithPen(timeline, filled, mask);

                        return;
                    }
                    timeline.fromTo(svg.querySelectorAll('path'), { drawSVG: '0%' }, { drawSVG: '100%', duration: 2.2, ease: 'power2.inOut', stagger: 1.7 }, 0);
                });
            }).catch(() => {
                if (!controller.signal.aborted) {
                    self.add(() => timeline.to(image, { clipPath: 'inset(-20% -10% -20% -10%)', duration: 2.1, ease: 'power2.inOut', clearProps: 'clipPath' }, 0));
                }
            });
        });
    });

    return () => {
        controller.abort();
        context.revert();
        unmount();
    };
}

/** 가이드라인: 한 뭉치로 겹친 카드가 펼쳐지고, 포인터를 따라 빛과 기울기가 움직임 */
export function guideScene(root) {
    const section = root.querySelector('.guide');
    const list = section.querySelector('.guide__list');
    const cards = [...section.querySelectorAll('.guide__card')];
    const mm = gsap.matchMedia();
    mm.add('(min-width: 1100px)', () => {
        const middle = (cards.length - 1) / 2;
        gsap.from(cards, {
            x: (i) => cards[Math.round(middle)].offsetLeft - cards[i].offsetLeft,
            y: (i) => 120 + Math.abs(i - middle) * 14,
            rotation: (i) => (i - middle) * 7,
            ease: 'power2.out',
            stagger: 0.04,
            scrollTrigger: { trigger: list, start: 'top 98%', end: 'top 52%', scrub: 0.7, invalidateOnRefresh: true },
        });
        const undo = cards.map((card) => {
            const [rx, ry] = ['rotationX', 'rotationY'].map((name) => gsap.quickTo(card.firstElementChild.parentElement, name, { duration: 0.5, ease: 'power3' }));
            gsap.set(card, { transformPerspective: 700 });
            const move = (event) => {
                const rect = card.getBoundingClientRect();
                const [u, v] = [(event.clientX - rect.left) / rect.width, (event.clientY - rect.top) / rect.height];
                rx((0.5 - v) * 8);
                ry((u - 0.5) * 8);
            };
            const leave = () => {
                rx(0);
                ry(0);
            };
            card.addEventListener('pointermove', move);
            card.addEventListener('pointerleave', leave);

            return () => {
                card.removeEventListener('pointermove', move);
                card.removeEventListener('pointerleave', leave);
            };
        });

        return () => undo.forEach((fn) => fn());
    });
    mm.add('(max-width: 1099.98px)', () => {
        cards.forEach((card) => gsap.from(card, { y: 70, opacity: 0, rotationX: -25, transformPerspective: 700, duration: 1, ease: 'expo.out', scrollTrigger: { trigger: card, start: 'top 92%', once: true } }));
    });
    mm.add('(hover: hover) and (pointer: fine)', () => {
        const undo = cards.map(pixelFill);

        return () => undo.forEach((fn) => fn());
    });
    mm.add('all', () => wave(section.querySelectorAll('.tech__bars i')));

    return () => mm.revert();
}

/** 디더 격자: 뒤섞인 글자 칸이 가운데 줄에 fuse.lab 을 맞춰 냄 */
export function ditherScene(root) {
    const section = root.querySelector('.dither');
    const grid = section.querySelector('.dither__grid');
    const cells = [...grid.querySelectorAll('.dither__cell')];
    const state = dotState({ gather: 0, spread: 420, shimmer: 0.2, force: 46, reach: 130, morph: 0, focus: 0 });
    const glyphOf = (cell) => cell.firstElementChild.className.match(/g-([\w-]+)/)[1];
    const sources = Object.fromEntries(cells.map((cell) => [glyphOf(cell), cell.firstElementChild]));
    const answers = { 10: ['', '', 'motif-1 f u s e dot l a b motif-2', '', ''], 5: ['', 'f u s e dot', 'motif-1 l a b motif-2', '', ''] };

    const unmount = lazyMount(section, async (signal) => {
        const names = Object.keys(sources);
        // 칸 안 자리는 이미지 크기가 정해진 뒤에야 잴 수 있음
        await Promise.all(cells.filter((cell) => cell.offsetWidth).map((cell) => {
            cell.firstElementChild.loading = 'eager';

            return cell.firstElementChild.decode().catch(() => null);
        }));
        const art = await Promise.all(names.map((name) => loadDots(sources[name].getAttribute('src')))).then((all) => Object.fromEntries(all.map((dots, i) => [names[i], dots]))).catch(() => null);
        if (!art || signal.aborted) {
            return null;
        }
        const field = createDotField(grid, {
            state,
            trigger: section,
            onLost: () => section.classList.remove('is-gl'),
            build() {
                const shown = cells.filter((cell) => cell.offsetWidth);
                const columns = shown.filter((cell) => cell.offsetTop === shown[0].offsetTop).length;
                const answer = (answers[columns] ?? []).map((row) => row.split(' ').filter(Boolean));
                // 글자마다 칸 안 자리는 g-* 규칙(CSS)이 정하므로 화면에 있는 같은 글자의 자리를 그대로 씀
                const boxes = Object.fromEntries(shown.map((cell) => {
                    const img = cell.firstElementChild;

                    return [glyphOf(cell), [img.offsetLeft, img.offsetTop, img.offsetWidth, img.offsetHeight]];
                }));
                const spot = (cell, glyph, dot) => {
                    const [x, y, w, h] = boxes[glyph];

                    return [cell.offsetLeft + x + dot.x * w, cell.offsetTop + y + dot.y * h, Math.max(0.6, dot.r * w)];
                };

                return shown.flatMap((cell, i) => {
                    const from = glyphOf(cell);
                    const row = answer[Math.floor(i / columns)];
                    const to = row?.[i % columns];
                    const goal = to && boxes[to] ? to : from;
                    const total = Math.max(art[from].length, art[goal].length);

                    return Array.from({ length: total }, (_, n) => {
                        const a = art[from][n % art[from].length];
                        const b = art[goal][(goal === from ? n : n * 101) % art[goal].length];
                        const [x, y, r] = spot(cell, from, a);
                        const [x2, y2, r2] = spot(cell, goal, b);

                        return { x, y, r, x2, y2, r2, color: a.color, group: to ? 1 : 0 };
                    });
                });
            },
        });

        return field;
    }, () => section.classList.add('is-gl'));

    const mm = gsap.matchMedia();
    mm.add({ wide: WIDE, all: 'all' }, (context) => {
        gsap.to(state, { gather: 1, ease: 'none', scrollTrigger: { trigger: grid, start: 'top 95%', end: 'top 25%', scrub: 0.6 } });
        gsap.fromTo(grid, { rotationX: 38, scale: 0.86, transformPerspective: 1400, transformOrigin: '50% 100%' }, { rotationX: 0, scale: 1, ease: 'none', scrollTrigger: { trigger: grid, start: 'top bottom', end: 'top 15%', scrub: 0.6 } });
        gsap.timeline({
            defaults: { ease: 'none' },
            scrollTrigger: context.conditions.wide ? { trigger: section, start: 'top top', end: 'bottom bottom', scrub: 0.6 } : { trigger: grid, start: 'top 45%', end: 'bottom 75%', scrub: 0.6 },
        })
            .to(state, { morph: 1, duration: 0.6 }, 0.12)
            .to(state, { focus: 1, duration: 0.3 }, 0.5)
            .to({}, { duration: 0.2 }, 0.8);
    });

    return () => {
        mm.revert();
        unmount();
        section.classList.remove('is-gl');
    };
}

/** 문의: 폼은 그대로 두고 왼쪽 장식만 움직임 */
export function contactScene(root) {
    const section = root.querySelector('.contact');
    const image = section.querySelector('img[src*="contact-dither"]');
    const words = section.querySelector('.contact__words');
    const mm = gsap.matchMedia();
    mm.add('(min-width: 1024px)', () => {
        const state = dotState({ gather: 0, spread: 300, shimmer: 0.35, force: 40, reach: 70 });
        const unmount = lazyMount(section, (signal) => dotsFromImages(image.parentElement, [image], { state, signal, bleed: 260, pointerArea: section }));
        gsap.to(state, { gather: 1, ease: 'none', scrollTrigger: { trigger: section, start: 'top 65%', end: 'top 10%', scrub: 0.6 } });
        gsap.timeline({ scrollTrigger: { trigger: section, start: 'top 35%', end: 'bottom bottom', scrub: 0.6 }, defaults: { ease: 'none' } })
            .fromTo(words, { '--from': '0%', '--to': '0%' }, { '--to': '100%', duration: 1 })
            .to(words, { '--from': '100%', duration: 1 });

        return unmount;
    });

    return () => mm.revert();
}
