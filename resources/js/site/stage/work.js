// 포트폴리오 스토리 · 프로세스 · 서비스
import { createCloud } from './cloud';
import { dotsFromImages, dotState } from './dots';
import { createHalftone } from './halftone';
import { pixelReveal } from './pixels';
import { gsap, lazyMount, ScrollTrigger, splitKerned, stuck, WIDE } from './scene';

/** 스토리: 멈춰 선 채 스크롤로 프로젝트가 넘어가고 배경 사진은 망점으로 이어 붙음 */
export function storyScene(root) {
    const section = root.querySelector('.story');
    const track = section.querySelector('.story__track');
    const swiper = track?.swiper;
    if (!swiper) {
        return () => {};
    }
    // loop 가 DOM 순서를 바꾸므로 원래 순서대로 잡아 둠
    const order = (slide, index) => Number(slide.dataset.swiperSlideIndex ?? index);
    const slides = [...swiper.slides].sort((a, b) => order(a, 0) - order(b, 0));
    const urls = slides.map((slide) => slide.querySelector('.story__bg')?.currentSrc || slide.querySelector('.story__bg')?.src);
    const last = slides.length - 1;
    const values = { position: swiper.realIndex, intro: 0, zoom: 1.16 };
    let target = values.position;
    let screen = null;
    const push = () => screen && Object.assign(screen.state, values);
    const glide = gsap.quickTo(values, 'position', { duration: 1.1, ease: 'power2.out', onUpdate: push });
    // 끌리는 정도까지 담은 위치. 마지막 → 처음은 되감지 않고 한 칸 더 간 것으로 이어 셈
    const onTranslate = () => {
        const count = slides.length;
        const place = Math.min(count - 1, Math.max(0, Math.round(-swiper.translate / swiper.width)));
        const near = slides.indexOf(swiper.slides[place]);
        let step = near - swiper.translate / swiper.width - place - target;
        if (!swiper.width || near < 0) {
            return;
        }
        if (swiper.params.loop) {
            step -= Math.round(step / count) * count;
        }
        if (Math.abs(step) < 0.0005) {
            return;
        }
        target += step;
        if (screen) {
            screen.state.dir = target >= values.position ? 1 : -1;
        }
        glide(target);
    };
    if (last > 0) {
        swiper.on('setTranslate', onTranslate);
    }

    const unmount = urls.every(Boolean)
        ? lazyMount(section, (signal) => createHalftone(track, urls, { trigger: section, signal, onLost: () => section.classList.remove('is-gl') }), (made) => {
            screen = made;
            push();
            section.classList.add('is-gl');
        })
        : () => {};

    const enter = (slide) => {
        const parts = slide.querySelectorAll('.story__lead, .story__title, .story__tagline, .story__keywords, .story__btn');
        gsap.fromTo(parts, { y: 44, opacity: 0 }, { y: 0, opacity: 1, duration: 1, ease: 'expo.out', stagger: 0.07, delay: 0.2, overwrite: true, clearProps: 'transform,opacity' });
        gsap.fromTo(slide.querySelector('.story__word'), { xPercent: 26 }, { xPercent: 0, duration: 1.6, ease: 'expo.out', overwrite: true });
    };
    const onChange = () => enter(slides[swiper.realIndex]);
    swiper.on('realIndexChange', onChange);

    const context = gsap.context(() => {
        gsap.to(values, { intro: 1, ease: 'none', onUpdate: push, scrollTrigger: { trigger: section, start: 'top 92%', end: 'top 8%', scrub: 0.4 } });
        gsap.fromTo(values, { zoom: 1.16 }, { zoom: 1, ease: 'none', onUpdate: push, scrollTrigger: { trigger: section, start: 'top bottom', end: 'top top', scrub: 0.4 } });
        ScrollTrigger.create({ trigger: section, start: 'top 45%', once: true, onEnter: () => enter(slides[swiper.realIndex]) });
    });

    const mm = gsap.matchMedia();
    mm.add(WIDE, () => {
        if (last < 1) {
            return undefined;
        }
        let wanted = -1;
        const follow = (self, speed) => {
            const index = Math.round(self.progress * last);
            if (index !== wanted) {
                wanted = index;
                swiper.params.loop ? swiper.slideToLoop(index, speed) : swiper.slideTo(index, speed);
            }
        };
        const range = ScrollTrigger.create({ ...stuck(section, track), onUpdate: (self) => follow(self), onRefresh: (self) => follow(self, 0) });
        // 끌기·키보드로 넘겼으면 스크롤 위치를 그 프로젝트 자리로 맞춤 (멈춰 있는 구간이라 화면은 그대로)
        const settle = () => {
            const inside = window.scrollY >= range.start - 1 && window.scrollY <= range.end + 1;
            if (inside && swiper.realIndex !== wanted) {
                wanted = swiper.realIndex;
                window.scrollTo({ top: range.start + (wanted / last) * (range.end - range.start), behavior: 'instant' });
            }
        };
        swiper.on('transitionEnd', settle);

        return () => swiper.off('transitionEnd', settle);
    });

    const uncursor = last > 0 ? dragCursor(section) : () => {};

    return () => {
        mm.revert();
        context.revert();
        unmount();
        uncursor();
        gsap.killTweensOf(values);
        section.classList.remove('is-gl');
        if (!swiper.destroyed) {
            swiper.off('setTranslate', onTranslate);
            swiper.off('realIndexChange', onChange);
        }
    };
}

/** 스토리 위에서 포인터를 따라다니는 DRAG 표식 */
function dragCursor(section) {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return () => {};
    }
    const mark = document.createElement('div');
    mark.className = 'story__cursor home-mono';
    mark.setAttribute('aria-hidden', 'true');
    mark.textContent = '← DRAG →';
    section.append(mark);
    gsap.set(mark, { xPercent: -50, yPercent: -50, scale: 0 });
    const x = gsap.quickTo(mark, 'x', { duration: 0.45, ease: 'power3' });
    const y = gsap.quickTo(mark, 'y', { duration: 0.45, ease: 'power3' });
    let shown = false;
    let pressed = false;
    let at = 0;
    // 커서가 글자를 가리지 않게 표식을 커서 아래에 띄움. 화면 아래쪽에서는 위로
    const beside = (top) => top + (top > window.innerHeight - 90 ? -46 : 46);
    const size = () => (shown ? (pressed ? 0.78 : 1) : 0);
    const show = (on) => {
        if (on !== shown) {
            shown = on;
            gsap.to(mark, { scale: size(), duration: 0.45, ease: on ? 'back.out(2)' : 'power3.in', overwrite: 'auto' });
        }
    };
    const press = (event) => {
        pressed = event.type === 'pointerdown';
        gsap.to(mark, { scale: size(), duration: 0.35, ease: 'power3.out', overwrite: 'auto' });
    };
    const move = (event) => {
        at = event.clientY;
        if (!shown) {
            // 숨어 있던 자리에서 날아오지 않고 포인터 자리에서 나타남
            gsap.set(mark, { x: event.clientX, y: beside(event.clientY) });
            x(event.clientX, event.clientX);
            y(beside(event.clientY), beside(event.clientY));
        }
        x(event.clientX);
        y(beside(event.clientY));
        show(!event.target.closest('a, button'));
    };
    const leave = () => show(false);
    // 화면이 멈춰 있는 구간에서는 스크롤해도 포인터가 여전히 위에 있으므로, 섹션이 벗어났을 때만 숨김
    const onScroll = () => {
        const box = section.getBoundingClientRect();
        if (at < box.top || at > box.bottom) {
            leave();
        }
    };
    section.addEventListener('pointerdown', press);
    window.addEventListener('pointerup', press);
    window.addEventListener('pointercancel', press);
    section.addEventListener('pointermove', move, { passive: true });
    section.addEventListener('pointerleave', leave);
    window.addEventListener('scroll', onScroll, { passive: true });

    return () => {
        section.removeEventListener('pointermove', move);
        section.removeEventListener('pointerleave', leave);
        section.removeEventListener('pointerdown', press);
        window.removeEventListener('pointerup', press);
        window.removeEventListener('pointercancel', press);
        window.removeEventListener('scroll', onScroll);
        mark.remove();
    };
}

/** 프로세스: IN THE MAKING 이 점에서 맺혀 따라오고, 단계 카드가 차례로 열림 */
export function processScene(root) {
    const section = root.querySelector('.process');
    const art = section.querySelector('.process__art');
    const list = section.querySelector('.process__list');
    const mm = gsap.matchMedia();

    mm.add('(min-width: 1024px)', () => {
        const state = dotState({ gather: 0, spread: 520, shimmer: 0.22, force: 60, reach: 120 });
        const unmount = lazyMount(section, (signal) => dotsFromImages(art, art.querySelectorAll('img'), { state, signal, bleed: 320, trigger: section, pointerArea: section }));
        gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { trigger: list, start: 'top 90%', end: 'bottom 70%', scrub: 0.6 } })
            .to(state, { gather: 1, duration: 0.24 }, 0)
            .to(state, { gather: 0, duration: 0.2 }, 0.8);

        return unmount;
    });

    const veils = [];
    const context = gsap.context(() => {
        section.querySelectorAll('.step').forEach((step, i) => {
            const media = step.querySelector('.step__media');
            const image = media.querySelector('img');
            const bars = step.querySelector('.home-bars');
            const lit = bars.style.getPropertyValue('--lit');
            const title = splitKerned(step.querySelector('.step__title'), { type: 'lines,chars', mask: 'lines' });
            const veil = pixelReveal(media, i % 2 === 1);
            veils.push(veil);
            // 시작 전에는 검은 상자가 뒤의 점 글자를 가리지 않게 숨겨 둠
            gsap.set(media, { visibility: 'hidden' });
            // 둥근 모서리에 사진이 가는 선으로 비치지 않게 등장하는 동안만 가장자리를 잘라 둠
            const edge = `inset(1.5px round ${getComputedStyle(media).borderRadius})`;
            gsap.timeline({ scrollTrigger: { trigger: step, start: 'top 80%', once: true }, onComplete: () => title.revert() })
                .to(veil.state, { progress: 1, duration: 1.5, ease: 'power1.inOut', onStart: () => gsap.set(media, { visibility: 'visible', clipPath: edge }), onUpdate: veil.draw, onComplete: () => {
                    veil.destroy();
                    gsap.set(media, { clearProps: 'clipPath,visibility' });
                } }, 0)
                .from(image, { scale: 1.25, duration: 2, ease: 'expo.out' }, 0.2)
                .from(step.querySelector('.step__meta'), { opacity: 0, x: -24, duration: 0.7, ease: 'power3.out' }, 0.75)
                .fromTo(bars, { '--lit': '0%' }, { '--lit': lit, duration: 1.4, ease: 'power3.inOut' }, 0.8)
                .from(title.chars, { yPercent: 110, duration: 0.8, ease: 'expo.out', stagger: 0.022 }, 0.85)
                .from(step.querySelector('.step__desc'), { opacity: 0, y: 16, duration: 0.8, ease: 'power3.out' }, 1);
            gsap.fromTo(media, { yPercent: 5 }, { yPercent: -5, ease: 'none', scrollTrigger: { trigger: step, start: 'top bottom', end: 'bottom top', scrub: true } });
        });
    });

    return () => {
        mm.revert();
        context.revert();
        veils.forEach((veil) => veil.destroy());
    };
}

/** 서비스: 멈춰 선 채 스크롤로 항목이 바뀌고, 점 구름이 그 서비스 모양으로 변함 */
export function serviceScene(root) {
    const section = root.querySelector('.service');
    const inner = section.querySelector('.service__inner');
    const visual = section.querySelector('.service__visual');
    const image = visual.querySelector('img');
    const rows = [...section.querySelectorAll('.service__row')];
    const entry = { enter: 0 };
    let cloud = null;
    let current = Math.max(0, rows.findIndex((row) => row.getAttribute('aria-current') === 'true'));

    const unmount = lazyMount(section, () => createCloud(visual, { trigger: section, pointerArea: section, bleed: Math.round(Math.min(380, visual.clientWidth * 0.6)) }), (made) => {
        cloud = made;
        cloud.state.enter = entry.enter;
        cloud.show(current);
        image.style.visibility = 'hidden';
    });
    const onChange = (event) => {
        current = event.detail;
        cloud?.show(current);
    };
    section.addEventListener('service-change', onChange);

    const context = gsap.context(() => {
        gsap.to(entry, {
            enter: 1,
            ease: 'none',
            onUpdate: () => cloud && (cloud.state.enter = entry.enter),
            scrollTrigger: { trigger: section, start: 'top 75%', end: 'top 5%', scrub: 0.6 },
        });
        gsap.from(rows, { xPercent: -6, opacity: 0, duration: 0.9, ease: 'expo.out', stagger: 0.08, clearProps: 'all', scrollTrigger: { trigger: rows[0], start: 'top 85%', once: true } });
    });

    const mm = gsap.matchMedia();
    mm.add(WIDE, () => {
        let step = -1;
        let jumped = false;
        const range = ScrollTrigger.create({
            ...stuck(section, inner),
            onUpdate: (self) => {
                const next = Math.min(rows.length - 1, Math.floor(self.progress * rows.length));
                if (next !== step) {
                    step = next;
                    section.dispatchEvent(new CustomEvent('service-set', { detail: next }));
                }
                // 눌러서 옮겨 온 직후에는 고른 항목까지 찬 상태를 그대로 둠
                if (!jumped) {
                    section.dispatchEvent(new CustomEvent('service-fill', { detail: self.progress }));
                }
                jumped = false;
            },
        });
        if (range.progress === 0) {
            section.dispatchEvent(new CustomEvent('service-fill', { detail: 0 }));
        }
        const jump = (event) => {
            const index = rows.indexOf(event.currentTarget);
            if (range.isActive) {
                step = index;
                jumped = true;
                window.scrollTo({ top: range.start + ((index + 0.5) / rows.length) * (range.end - range.start), behavior: 'instant' });
            }
        };
        rows.forEach((row) => row.addEventListener('click', jump));

        return () => rows.forEach((row) => row.removeEventListener('click', jump));
    });

    return () => {
        mm.revert();
        context.revert();
        unmount();
        section.removeEventListener('service-change', onChange);
        image.style.visibility = '';
    };
}
