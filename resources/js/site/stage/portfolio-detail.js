// 포트폴리오 상세 연출. site/portfolio.js 가 상세 화면에서만 불러옴
import { createHalftone } from './halftone';
import { pixelReveal } from './pixels';
import { below, ctaScene, cyclePhoto, fillTitle, mountScenes } from './portfolio-shared';
import { gsap, ScrollTrigger, splitKerned } from './scene';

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

/** 긴 화면 캡처를 한 화면 크기씩 잘라 냄. 대표 이미지도 한 장 섞음 */
async function screenPieces(urls) {
    const pieces = [];
    for (const src of urls) {
        const image = new Image();
        image.src = src;
        if (!(await image.decode().then(() => true, () => false))) {
            continue;
        }
        const { naturalWidth: width, naturalHeight: height } = image;
        const cut = Math.min(height, width * 0.625);
        const count = Math.min(10, Math.max(1, Math.floor(height / cut)));
        for (let i = 0; i < count; i++) {
            const canvas = document.createElement('canvas');
            canvas.width = 560;
            canvas.height = 350;
            const from = Math.min(width, cut * 1.6);
            canvas.getContext('2d').drawImage(image, (width - from) / 2, count > 1 ? ((height - cut) * i) / (count - 1) : 0, from, cut, 0, 0, 560, 350);
            pieces.push(canvas);
        }
    }

    return pieces;
}

/** 창 뒤: 이 프로젝트의 화면들이 안으로 굽은 벽을 따라 줄마다 엇갈려 흘러감. 스크롤하면 더 빨리 넘어감 */
function screenWall(field, section, pieces) {
    const ROWS = 4;
    const COLUMNS = 8;
    const wall = document.createElement('div');
    wall.className = 'pf-wall';
    const cards = Array.from({ length: ROWS * COLUMNS }, (_, i) => {
        const card = document.createElement('canvas');
        const piece = pieces[(i * 3 + Math.floor(i / COLUMNS)) % pieces.length];
        card.width = piece.width;
        card.height = piece.height;
        card.getContext('2d').drawImage(piece, 0, 0);
        wall.append(card);

        return card;
    });
    field.replaceChildren(wall);

    const state = { time: 0, scroll: 0, enter: 0 };
    const place = () => {
        const width = field.clientWidth;
        // 좁은 화면에서도 카드가 알아볼 크기가 되도록 벽의 최소 폭을 둠
        const size = Math.max(width, 900);
        cards.forEach((card, i) => {
            const row = Math.floor(i / COLUMNS);
            const way = row % 2 ? -1 : 1;
            const turn = gsap.utils.wrap(0, 1, (i % COLUMNS) / COLUMNS + row * 0.04 + way * (state.time + state.scroll * 0.35));
            const angle = (turn - 0.5) * 160;
            const radian = (angle * Math.PI) / 180;
            const side = Math.min(1, Math.abs(angle) / 45);
            const y = (row - (ROWS - 1) / 2) * size * 0.165 + (1 - state.enter) * size * 0.12 * (row + 1);
            card.style.transform = `translate(-50%, -50%) translate3d(${Math.sin(radian) * size * 0.75}px, ${y}px, ${size * (0.35 - 0.75 * Math.cos(radian))}px) rotateY(${-angle}deg)`;
            card.style.opacity = state.enter * (0.16 + 0.42 * side * side);
        });
        wall.style.perspective = `${size * 0.7}px`;
        wall.style.setProperty('--card', `${size * 0.235}px`);
    };
    place();
    gsap.to(state, { time: 1, duration: 70, ease: 'none', repeat: -1, onUpdate: place, scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom top', toggleActions: 'play pause resume pause' } });
    gsap.to(state, { scroll: 1, ease: 'none', scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom top', scrub: 0.8 } });
    gsap.to(state, { enter: 1, ease: 'none', scrollTrigger: { trigger: section, start: 'top 85%', end: 'top 25%', scrub: 0.6 } });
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
        gsap.fromTo(browser, { transformPerspective: 1600, rotationX: 32, scale: 0.86, y: 90, transformOrigin: '50% 100%' }, { rotationX: 0, scale: 1, y: 0, ease: 'none', scrollTrigger: { trigger: section, start: 'top 75%', end: 'top top', scrub: 0.6 } });
        if (below(browser)) {
            veil = pixelReveal(screen.parentElement, true);
            veil.draw();
            gsap.to(veil.state, { progress: 1, duration: 1.7, ease: 'power1.inOut', onUpdate: veil.draw, onComplete: () => veil.destroy(), scrollTrigger: { trigger: browser, start: 'top 70%', once: true } });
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

    screenPieces(photos).then((pieces) => {
        if (pieces.length && !controller.signal.aborted) {
            context.add(() => screenWall(field, section, pieces));
        }
    });

    return () => {
        controller.abort();
        context.revert();
        veil?.destroy();
        field.replaceChildren();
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
