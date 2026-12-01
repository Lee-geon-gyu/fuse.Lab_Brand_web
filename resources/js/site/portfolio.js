// site/portfolio 기능의 Alpine 컴포넌트 { 이름: factory }
// 마퀴는 Swiper(lib/slider), 등장·스크롤 연출은 GSAP(lib/motion). hover 는 CSS transition
import { createSlider, modules } from '../lib/slider';
import { animate, gsap, ScrollTrigger, reducedMotion } from '../lib/motion';

/** 요소마다 화면에 들어올 때 아래에서 올라오며 나타남 (한 번) */
function fadeUpOnScroll(targets, { y = 48, duration = 0.9, start = 'top 88%' } = {}) {
    for (const target of gsap.utils.toArray(targets)) {
        gsap.from(target, {
            autoAlpha: 0,
            y,
            duration,
            ease: 'power3.out',
            scrollTrigger: { trigger: target, start, once: true },
        });
    }
}

/** 하단 CTA (Your project could be next.): 제목 두 줄과 버튼이 차례로 올라옴 */
function revealCta(root) {
    const section = root.querySelector('.pf-cta');
    if (!section) {
        return;
    }

    const lines = section.querySelectorAll('[data-pf-cta-title] > div');
    const button = section.querySelector('a');
    gsap.timeline({ scrollTrigger: { trigger: section, start: 'top 65%', once: true } })
        .from(lines, { autoAlpha: 0, y: 60, duration: 1, ease: 'power3.out', stagger: 0.15 })
        .from(button, { autoAlpha: 0, y: 24, duration: 0.7, ease: 'power3.out' }, '-=0.4');
}

/** 더보기로 붙은 타일 등장 */
function revealAppended(tiles) {
    if (reducedMotion() || !tiles.length) {
        return;
    }
    gsap.from(tiles, { autoAlpha: 0, y: 48, duration: 0.8, ease: 'power3.out', stagger: 0.08, clearProps: 'opacity,visibility,transform' });
}

/**
 * 포트폴리오 목록의 'Load more +' 와 등장 연출.
 * 다음 페이지를 ?page=N&partial=1 로 받아 그리드 뒤에 이어 붙인다 (X-Has-More 헤더로 남은 항목 여부 확인)
 */
const portfolioList = ({ url, page, hasMore, shown }) => ({
    page,
    hasMore,
    shown,
    loading: false,
    failed: false,
    mm: null,

    init() {
        const root = this.$el.closest('main') ?? document;

        this.mm = animate(() => {
            // 히어로: 큰 제목 두 줄 → 설명·필터
            const title = root.querySelector('[data-pf-hero-title]');
            if (title) {
                const pill = title.querySelector('span.relative');
                gsap.timeline({ defaults: { ease: 'power3.out' } })
                    .from(title.children, { autoAlpha: 0, y: 70, duration: 1, stagger: 0.14 })
                    .from(pill, { scaleX: 0.4, transformOrigin: 'left center', duration: 0.9 }, '<0.1')
                    .from(root.querySelector('[data-pf-hero-foot]'), { autoAlpha: 0, y: 24, duration: 0.8 }, '-=0.5');
            }

            // More works 머리글 → 타일(보이는 것부터 줄 단위로)
            fadeUpOnScroll(this.$el.querySelectorAll('h2, h2 + p'), { y: 40 });
            ScrollTrigger.batch(this.$refs.grid.querySelectorAll('[data-pf-tile]'), {
                start: 'top 92%',
                once: true,
                onEnter: (batch) => gsap.from(batch, { autoAlpha: 0, y: 60, duration: 0.9, ease: 'power3.out', stagger: 0.12, clearProps: 'opacity,visibility,transform' }),
            });

            revealCta(root);
        });
    },

    destroy() {
        this.mm?.revert();
    },

    async more() {
        if (this.loading || !this.hasMore) {
            return;
        }
        this.loading = true;
        this.failed = false;

        try {
            const next = this.page + 1;
            const target = new URL(url, window.location.origin);
            target.searchParams.set('page', next);
            target.searchParams.set('partial', '1');

            const res = await fetch(target, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } });
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }

            const html = await res.text();
            const before = this.$refs.grid.children.length;
            this.$refs.grid.insertAdjacentHTML('beforeend', html);
            this.page = next;
            this.hasMore = res.headers.get('X-Has-More') === '1';
            this.shown = this.$refs.grid.children.length;
            revealAppended([...this.$refs.grid.children].slice(before));
            ScrollTrigger.refresh();

            // 새로고침해도 불러온 만큼 유지되도록 주소의 page 를 맞춘다
            const here = new URL(window.location.href);
            here.searchParams.set('page', next);
            window.history.replaceState(null, '', here);
        } catch {
            this.failed = true;
        } finally {
            this.loading = false;
        }
    },
});

/**
 * 목록 마퀴(Swiper). 같은 줄(슬라이드)을 이어 붙이고 loop + autoplay(delay 0)로 흘림.
 * 슬라이드 한 장이 지나가는 시간(speed)을 폭에 비례시켜 화면 크기와 무관하게 초당 이동 거리를 일정하게 유지
 */
const PX_PER_SECOND = 50;

const portfolioMarquee = () => ({
    slider: null,
    onResize: null,

    init() {
        const slides = this.$el.querySelectorAll('.swiper-slide');
        const speed = () => Math.max(4000, Math.round((slides[0].offsetWidth / PX_PER_SECOND) * 1000));

        this.slider = createSlider(this.$el, {
            modules: [modules.Autoplay],
            slidesPerView: 'auto',
            loop: true,
            allowTouchMove: false,
            speed: speed(),
            // 움직임 줄이기: 흐르지 않고 첫 화면만 보여 줌
            autoplay: reducedMotion() ? false : { delay: 0, disableOnInteraction: false, pauseOnMouseEnter: true },
        });

        this.onResize = () => {
            this.slider.params.speed = speed();
        };
        window.addEventListener('resize', this.onResize);
    },

    destroy() {
        window.removeEventListener('resize', this.onResize);
        this.slider?.destroy();
    },
});

/**
 * 상세 페이지 연출: 히어로 큰 워드마크 등장, 개요 문장 줄별 등장,
 * 화면 캡처가 페이지 스크롤에 맞춰 올라가는 스크롤 연동, 사이트 바로가기·NEXT PROJECT 등장
 */
const portfolioDetail = () => ({
    mm: null,

    init() {
        const root = this.$el;
        const q = (selector) => root.querySelector(selector);

        this.mm = animate(() => {
            // 히어로: 메타줄 → 워드마크(+마름모) → 부제
            gsap.timeline({ defaults: { ease: 'power4.out' } })
                .from(q('[data-pf-hero-meta]'), { autoAlpha: 0, y: -20, duration: 0.8 })
                .from(q('[data-pf-hero-title]'), { autoAlpha: 0, y: 140, duration: 1.4 }, '-=0.5')
                .from(q('[data-pf-hero-sub]') ?? [], { autoAlpha: 0, y: 30, duration: 0.9 }, '-=0.9');

            // 개요 문장: 줄별로 올라옴
            const lines = root.querySelectorAll('[data-pf-line]');
            if (lines.length) {
                gsap.from(lines, {
                    autoAlpha: 0,
                    y: 70,
                    duration: 1,
                    ease: 'power3.out',
                    stagger: 0.18,
                    scrollTrigger: { trigger: q('[data-pf-statement]'), start: 'top 80%', once: true },
                });
            }

            // 화면 캡처: 브라우저 프레임 안에서 긴 캡처가 스크롤에 맞춰 위로 움직임
            const frame = q('[data-pf-browser]');
            const screen = q('[data-pf-screen]');
            const image = q('[data-pf-screen-img]');
            let cleanup;
            if (frame && screen && image) {
                screen.classList.add('is-scrub');
                screen.scrollTop = 0;

                const distance = () => Math.max(0, image.offsetHeight - screen.clientHeight);
                gsap.to(image, {
                    y: () => -distance(),
                    ease: 'none',
                    scrollTrigger: { trigger: frame, start: 'top 75%', end: 'bottom 25%', scrub: 0.6, invalidateOnRefresh: true },
                });
                gsap.from(frame, {
                    autoAlpha: 0,
                    y: 80,
                    duration: 1,
                    ease: 'power3.out',
                    scrollTrigger: { trigger: frame, start: 'top 88%', once: true },
                });

                const refresh = () => ScrollTrigger.refresh();
                image.addEventListener('load', refresh, { once: true });
                cleanup = () => {
                    image.removeEventListener('load', refresh);
                    screen.classList.remove('is-scrub');
                };
            }

            // 사이트 바로가기 원형 버튼: 튕기며 나타남
            const visit = q('a[target="_blank"]');
            if (visit) {
                gsap.from(visit, {
                    autoAlpha: 0,
                    scale: 0.4,
                    duration: 0.9,
                    ease: 'back.out(2)',
                    scrollTrigger: { trigger: visit, start: 'top 85%', once: true },
                });
            }

            // NEXT PROJECT: 속이 빈 제목이 옆에서 들어오고 화살표 원이 돎
            const next = q('[data-pf-next-title]');
            if (next) {
                const trigger = { trigger: next, start: 'top 85%', once: true };
                gsap.from(next, { autoAlpha: 0, x: -120, duration: 1.2, ease: 'power4.out', scrollTrigger: trigger });
                gsap.from(q('[data-pf-next-arrow]'), { autoAlpha: 0, rotation: -90, scale: 0.6, duration: 1, ease: 'power3.out', scrollTrigger: trigger });
            }

            revealCta(root);

            return cleanup;
        });
    },

    destroy() {
        this.mm?.revert();
    },
});

export default { portfolioList, portfolioMarquee, portfolioDetail };
