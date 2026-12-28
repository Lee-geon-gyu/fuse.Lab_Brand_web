// 포트폴리오 상세 연출. site/portfolio.js 가 상세 화면에서만 불러옴
import { createHalftone } from './halftone';
import { below, ctaScene, cyclePhoto, fillTitle, mountScenes } from './portfolio-shared';
import { gsap, lazyMount, ScrollTrigger, splitKerned } from './scene';
import { createVeil, createWall } from './screens';

/** 히어로: 대표 이미지가 망점에서 맺혀 천천히 다가오고, 스크롤하면 다시 부서짐. 제목은 줄 아래에서 솟아오름 */
function heroScene(root, gated) {
    const section = root.querySelector('[data-pf-detail-hero]');
    const host = section.querySelector('[data-pf-hero-art]');
    const image = host?.querySelector('img');
    const title = section.querySelector('[data-pf-hero-title]');
    const controller = new AbortController();
    const values = { enter: gated ? 0 : 1, leave: 0, zoom: gated ? 1.18 : 1 };
    let screen = null;
    const push = () => screen && Object.assign(screen.state, { intro: values.enter * (1 - values.leave), zoom: values.zoom });

    const context = gsap.context(() => {
        gsap.to(values, { leave: 0.75, ease: 'none', onUpdate: push, scrollTrigger: { trigger: section, start: '15% top', end: 'bottom top', scrub: 0.5 } });
        gsap.to(title, { yPercent: -14, ease: 'none', scrollTrigger: { trigger: section, start: 'top top', end: 'bottom top', scrub: 0.5 } });
        if (!gated) {
            return;
        }
        const split = splitKerned(title.querySelector('[data-pf-word]'), { type: 'words,chars' });
        const sub = section.querySelector('[data-pf-hero-sub]');
        gsap.set(title, { clipPath: 'inset(-20% -100vw -24% -100vw)' });
        const timeline = gsap.timeline({ delay: 0.15, onComplete: () => {
            split.revert();
            gsap.set(title, { clearProps: 'clipPath' });
        } })
            .from(split.chars, { yPercent: 130, rotation: 8, transformOrigin: '0% 100%', duration: 1.3, ease: 'expo.out', stagger: 0.05 })
            .from(title.querySelector('.pf-diamond'), { scale: 0, rotation: -270, duration: 1.2, ease: 'back.out(1.8)', clearProps: 'transform' }, 0.7)
            .from(section.querySelector('[data-pf-hero-meta]').children, { y: -18, opacity: 0, duration: 0.9, ease: 'expo.out', stagger: 0.08, clearProps: 'transform,opacity' }, 0.5);
        if (sub) {
            timeline.from(sub, { clipPath: 'inset(-20% 100% -20% 0%)', duration: 1.1, ease: 'expo.out', clearProps: 'clipPath' }, 0.8);
        }
    });

    if (image) {
        if (gated) {
            image.style.visibility = 'hidden';
        }
        const show = () => (image.style.visibility = '');
        createHalftone(host, [image.src], { pointerArea: section, trigger: section, signal: controller.signal, shade: 1, onLost: show }).then((made) => {
            if (controller.signal.aborted) {
                made?.destroy();

                return;
            }
            if (!made) {
                show();

                return;
            }
            screen = made;
            push();
            image.style.visibility = 'hidden';
            context.add(() => {
                gsap.to(values, { enter: 1, duration: 2, ease: 'power2.out', onUpdate: push });
                gsap.to(values, { zoom: 1.02, duration: 2.6, ease: 'expo.out', onUpdate: push, onComplete: () => {
                    context.add(() => gsap.to(values, { zoom: 1.1, duration: 11, ease: 'sine.inOut', repeat: -1, yoyo: true, onUpdate: push }));
                } });
            });
        }).catch(show);
    }

    return () => {
        controller.abort();
        context.revert();
        screen?.destroy();
        if (image) {
            image.style.visibility = '';
        }
    };
}

/** 문구: 스크롤한 만큼 왼쪽부터 채워지고, 알약 사진은 이 프로젝트의 사진끼리 바뀜 */
function statementScene(root) {
    const block = root.querySelector('[data-pf-statement]');
    if (!block) {
        return () => {};
    }
    const pill = block.querySelector('[data-pf-pill]');
    const context = gsap.context(() => {
        fillTitle(block, { rise: false, scrollTrigger: { trigger: block, start: 'top 82%', end: 'bottom 45%', scrub: 0.6 } });
        if (pill && below(pill)) {
            gsap.from(pill, { clipPath: 'inset(0% 50% round 999px)', duration: 1.2, ease: 'expo.inOut', clearProps: 'clipPath', scrollTrigger: { trigger: pill, start: 'top 85%', once: true } });
        }
    });
    const photos = [root.querySelector('[data-pf-hero-art] img')?.src, pill?.querySelector('img').src].filter(Boolean);
    const stop = pill && new Set(photos).size > 1 ? cyclePhoto(pill, photos) : () => {};

    return () => {
        stop();
        context.revert();
    };
}

/** 프로젝트 정보: 줄마다 왼쪽부터 열리고 키워드가 차례로 나타남 */
function infoScene(root) {
    const context = gsap.context(() => {
        root.querySelectorAll('[data-pf-info-head] > *, [data-pf-row]').forEach((row) => {
            if (!below(row)) {
                return;
            }
            const timeline = gsap.timeline({ scrollTrigger: { trigger: row, start: 'top 86%', once: true } })
                .from(row, { clipPath: 'inset(-10% 100% -10% 0%)', duration: 1.3, ease: 'expo.inOut', clearProps: 'clipPath' });
            const chips = row.querySelectorAll('li');
            if (chips.length) {
                timeline.from(chips, { y: 18, opacity: 0, duration: 0.7, ease: 'expo.out', stagger: 0.07, clearProps: 'transform,opacity' }, 0.5);
            }
        });
    });

    return () => context.revert();
}

/** 화면 캡처: 창이 뒤로 누워 있다가 일어서고, 안의 화면이 스스로 오르내림. 직접 만지면 멈춤 */
function screenScene(root) {
    const section = root.querySelector('[data-pf-showcase]');
    if (!section) {
        return () => {};
    }
    const field = section.querySelector('[data-pf-field]');
    const browser = section.querySelector('[data-pf-browser]');
    const screen = section.querySelector('[data-pf-screen]');
    const visit = section.querySelector('[data-pf-visit]');
    const controller = new AbortController();
    let veil = null;
    const photos = [screen?.querySelector('img').src, root.querySelector('[data-pf-hero-art] img')?.src].filter(Boolean);

    const context = gsap.context(() => {
        if (visit) {
            gsap.from(visit, { scale: 0, rotation: -120, duration: 1, ease: 'back.out(1.7)', clearProps: 'transform', scrollTrigger: { trigger: visit, start: 'top 96%', once: true } });
        }
        if (!browser) {
            return;
        }
        gsap.fromTo(browser, { transformPerspective: 1600, rotationX: 32, scale: 0.86, y: 90, transformOrigin: '50% 100%' }, { rotationX: 0, scale: 1, y: 0, ease: 'none', scrollTrigger: {
            trigger: section,
            start: 'top 75%',
            end: 'top top',
            scrub: 0.6,
            // 서는 동안에는 크기가 바뀌어도 다시 그리지 않고 한 장으로 움직임. 다 서면 풀어 또렷하게 함
            onEnter: () => (browser.style.willChange = 'transform'),
            onEnterBack: () => (browser.style.willChange = 'transform'),
            onScrubComplete: () => (browser.style.willChange = ''),
        } });
        veil = below(browser) ? createVeil(screen.parentElement, section) : null;
        if (veil) {
            gsap.to(veil.state, { progress: 1, duration: 1.7, ease: 'power1.inOut', onComplete: () => veil.destroy(), scrollTrigger: { trigger: browser, start: 'top 70%', once: true } });
        }
        let tour = null;
        let held = false;
        const start = () => {
            const distance = screen.scrollHeight - screen.clientHeight;
            if (tour || held || distance < 40) {
                return;
            }
            context.add(() => {
                tour = gsap.to(screen, { scrollTop: distance, duration: Math.max(6, distance / 170), ease: 'sine.inOut', delay: 1.6, repeat: -1, repeatDelay: 1.4, yoyo: true });
            });
        };
        const hold = () => {
            held = true;
            tour?.kill();
        };
        ['wheel', 'pointerdown', 'touchstart', 'keydown'].forEach((type) => screen.addEventListener(type, hold, { passive: true, signal: controller.signal }));
        const watcher = ScrollTrigger.create({
            trigger: screen,
            start: 'top 75%',
            end: 'bottom 10%',
            onToggle: (self) => {
                if (self.isActive) {
                    start();
                }
                tour?.paused(!self.isActive);
            },
        });
        // 지연 로딩 이미지는 불러온 뒤에야 길이를 알 수 있음
        screen.querySelector('img').addEventListener('load', () => watcher.isActive && start(), { signal: controller.signal });
    });

    const unmountWall = lazyMount(section, (signal) => {
        // 창이 서기 전에 캡처를 미리 풀어 둠
        const image = screen?.querySelector('img');
        if (image) {
            image.loading = 'eager';
            image.decode().catch(() => null);
        }

        return createWall(field, photos, { trigger: section, signal });
    }, ({ state }) => context.add(() => {
        const scrollTrigger = { trigger: section, start: 'top bottom', end: 'bottom top' };
        gsap.to(state, { ready: 1, duration: 0.8, ease: 'power2.out' });
        gsap.to(state, { turn: 1, duration: 70, ease: 'none', repeat: -1, scrollTrigger: { ...scrollTrigger, toggleActions: 'play pause resume pause' } });
        gsap.to(state, { scroll: 1, ease: 'none', scrollTrigger: { ...scrollTrigger, scrub: 0.8 } });
        gsap.to(state, { enter: 1, ease: 'none', scrollTrigger: { trigger: section, start: 'top 85%', end: 'top 25%', scrub: 0.6 } });
    }));

    return () => {
        controller.abort();
        context.revert();
        veil?.destroy();
        unmountWall();
    };
}

/** 다음 프로젝트: 사진이 천천히 다가오고 외곽선 글자가 왼쪽부터 채워지며, 화살표가 계속 흘러 나감 */
function nextScene(root) {
    const section = root.querySelector('[data-pf-next]');
    if (!section) {
        return () => {};
    }
    const context = gsap.context(() => {
        const title = section.querySelector('[data-pf-next-title]');
        const photo = section.querySelector('[data-pf-next-photo]');
        const arrow = section.querySelector('[data-pf-next-arrow] img');
        const scrollTrigger = { trigger: section, start: 'top 60%', end: 'bottom 85%', scrub: 0.6 };
        title.classList.add('pf-next-fill');
        gsap.fromTo(title, { '--fill': '0%' }, { '--fill': '125%', ease: 'none', scrollTrigger });
        gsap.fromTo(title, { x: 120 }, { x: 0, ease: 'none', scrollTrigger: { ...scrollTrigger, start: 'top bottom' } });
        if (photo) {
            photo.style.willChange = 'transform';
            gsap.fromTo(photo, { scale: 1.25 }, { scale: 1, ease: 'none', scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom bottom', scrub: 0.6 } });
        }
        const flow = gsap.timeline({ repeat: -1, repeatDelay: 1.3, scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom top', toggleActions: 'play pause resume pause' } });
        flow.to(arrow, { xPercent: 170, yPercent: -170, duration: 0.45, ease: 'power3.in' })
            .set(arrow, { xPercent: -170, yPercent: 170 })
            .to(arrow, { xPercent: 0, yPercent: 0, duration: 0.6, ease: 'expo.out' });
    });

    return () => {
        context.revert();
        section.querySelector('[data-pf-next-title]').classList.remove('pf-next-fill');
    };
}

/** @param {HTMLElement} root 상세 화면 전체 */
export const mountPortfolioDetail = (root) => mountScenes(root, [heroScene, statementScene, infoScene, screenScene, nextScene, ctaScene]);
