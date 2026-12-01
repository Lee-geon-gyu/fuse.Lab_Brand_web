// site/home 기능의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';
import { animate, gsap, reducedMotion, ScrollTrigger } from '../lib/motion';
import { createSlider, modules } from '../lib/slider';

const LOADER_KEY = 'fuselab-loader';
const LOADER_DONE = 'fuselab:loader-done';
const pad = (n) => String(n).padStart(2, '0');

/** 재현 가능한 난수 (점 흩뿌리기가 리사이즈마다 달라지지 않게) */
function seeded(seed) {
    let a = seed;

    return () => {
        a = (a + 0x6d2b79f5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;

        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

export default {
    // 메인 전체: 스크롤 등장(data-reveal) · 히어로 첫 등장 · 섹션별 연출 (GSAP + ScrollTrigger)
    homePage: () => ({
        mm: null,
        init() {
            const root = this.$el;
            const reveal = (el) => {
                const delay = Number.parseFloat(el.dataset.revealDelay ?? '0') || 0;
                // 디더 글자는 자리 이동 없이 깜빡이듯 나타남
                const shift = el.closest('.dither__cell') ? 0 : 32;
                gsap.from(el, {
                    autoAlpha: 0,
                    y: shift,
                    duration: shift ? 0.9 : 0.6,
                    delay,
                    ease: 'power3.out',
                    scrollTrigger: { trigger: el, start: 'top 92%', once: true },
                });
            };

            this.mm = animate(() => {
                root.querySelectorAll('[data-reveal]').forEach(reveal);

                // 히어로: 로더가 끝난 뒤(없으면 바로) 규칙선·워드마크·문구가 차례로 들어옴
                const intro = () => {
                    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
                    tl.from('.hero__wordmark', { yPercent: 18, autoAlpha: 0, duration: 1.1 })
                        .from('.hero__rule', { scaleX: 0, transformOrigin: 'left center', duration: 1 }, 0.2)
                        .from('.hero__meta > :not(.hero__rule)', { y: 16, autoAlpha: 0, duration: 0.7, stagger: 0.08 }, 0.5);
                };
                if (document.documentElement.classList.contains('has-loader')) {
                    window.addEventListener(LOADER_DONE, intro, { once: true });
                } else {
                    intro();
                }

                // 프로세스 막대 코드: 스크롤에 맞춰 밝은 구간이 차오름
                root.querySelectorAll('.step .home-bars').forEach((bar) => {
                    gsap.from(bar, {
                        '--lit': '0%',
                        duration: 1.2,
                        ease: 'power2.out',
                        scrollTrigger: { trigger: bar, start: 'top 90%', once: true },
                    });
                });

                // 팀 서명: 왼쪽에서 오른쪽으로 쓰이듯 드러남
                root.querySelectorAll('.member__sign').forEach((sign) => {
                    gsap.from(sign, {
                        clipPath: 'inset(0 100% 0 0)',
                        duration: 1.4,
                        ease: 'power2.inOut',
                        scrollTrigger: { trigger: sign, start: 'top 85%', once: true },
                    });
                });

                // 막대 장식(Tech Stack · Guideline 머리): 왼쪽부터 차례로 켜짐
                root.querySelectorAll('.tech__bars').forEach((bars) => {
                    gsap.from(bars.children, {
                        autoAlpha: 0,
                        duration: 0.3,
                        stagger: 0.025,
                        scrollTrigger: { trigger: bars, start: 'top 92%', once: true },
                    });
                });

                // 컨택트 디더 이미지: 스크롤에 따라 살짝 떠오름
                const contactArt = root.querySelector('.contact__side img');
                if (contactArt) {
                    gsap.fromTo(
                        contactArt,
                        { yPercent: 12 },
                        {
                            yPercent: -12,
                            ease: 'none',
                            scrollTrigger: { trigger: '.contact', start: 'top bottom', end: 'bottom top', scrub: 0.5 },
                        },
                    );
                }
            });
        },
        destroy() {
            this.mm?.revert();
        },
    }),

    // 첫 진입 로더: 세션당 한 번. 퍼센트가 차오르면 서서히 사라짐 (GSAP)
    siteLoader: () => ({
        percent: 0,
        tweens: [],
        init() {
            const root = document.documentElement;
            if (!root.classList.contains('has-loader')) {
                return;
            }

            try {
                sessionStorage.setItem(LOADER_KEY, '1');
            } catch {
                // 저장소를 쓸 수 없으면 새로고침마다 보일 뿐임
            }

            if (reducedMotion()) {
                this.percent = 100;
                this.finish(root);

                return;
            }

            const el = this.$el;
            const state = { p: 0 };
            const show = () => (this.percent = Math.round(state.p));

            // 배경 글자비·진행 사각형은 오가며 깜빡임
            gsap.to(el.querySelectorAll('.site-loader__rain'), {
                opacity: 0.55,
                duration: 2.5,
                ease: 'sine.inOut',
                yoyo: true,
                repeat: -1,
                stagger: 0.6,
            });
            gsap.fromTo(
                el.querySelectorAll('.site-loader__bar i'),
                { opacity: 0.2 },
                { opacity: 1, duration: 0.6, ease: 'sine.inOut', yoyo: true, repeat: -1, stagger: { each: 0.1, repeat: -1, yoyo: true } },
            );

            // 90% 까지는 정해진 시간으로, 페이지가 다 불러와지면 100% 까지 마저 채움
            const climb = gsap.to(state, { p: 90, duration: 2.2, ease: 'power3.out', onUpdate: show });
            let ready = document.readyState === 'complete';
            const done = () => {
                if (!ready) {
                    ready = true;
                }
                climb.then(() => gsap.to(state, { p: 100, duration: 0.35, ease: 'none', onUpdate: show, onComplete: () => this.finish(root) }));
            };
            if (ready) {
                done();
            } else {
                window.addEventListener('load', done, { once: true });
                gsap.delayedCall(3.5, done); // 외부 글꼴·모션 로딩이 늦어도 오래 붙잡지 않음
            }
        },
        finish(root) {
            const el = this.$el;
            const remove = () => {
                gsap.killTweensOf(el.querySelectorAll('*'));
                root.classList.remove('has-loader');
                el.remove();
                window.dispatchEvent(new Event(LOADER_DONE));
            };
            if (reducedMotion()) {
                remove();

                return;
            }
            gsap.to(el, { autoAlpha: 0, duration: 0.6, ease: 'power2.out', onComplete: remove });
        },
    }),

    // 히어로 모션: 움직임 줄이기 설정이면 정지 이미지, 화면 밖이면 iframe 을 내려 GPU 를 아낌
    heroMotion: () => ({
        reduced: false,
        visible: true,
        trigger: null,
        init() {
            const query = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.reduced = query.matches;
            query.addEventListener('change', (event) => (this.reduced = event.matches));

            this.trigger = ScrollTrigger.create({
                trigger: this.$el,
                start: 'top bottom+=200',
                end: 'bottom top-=200',
                onToggle: (self) => (this.visible = self.isActive),
            });
        },
        destroy() {
            this.trigger?.kill();
        },
    }),

    // 슬로건 배경의 흩어진 점 (시안 Dot field)
    dotField: () => ({
        init() {
            const canvas = this.$refs.canvas;
            const draw = () => {
                const { width, height } = canvas.getBoundingClientRect();
                const ratio = Math.min(window.devicePixelRatio || 1, 2);
                canvas.width = Math.round(width * ratio);
                canvas.height = Math.round(height * ratio);

                const ctx = canvas.getContext('2d');
                ctx.scale(ratio, ratio);
                const rand = seeded(1093);
                const radius = Math.max(1, (width / 1920) * 2.2);

                // [x 시작, x 폭, y 시작, y 폭, 개수, 오른쪽(+1)/왼쪽(-1)으로 짙어지는 방향]
                const regions = [
                    [0, 0.65, 0, 0.16, 70, -1],
                    [0.35, 0.3, 0, 0.1, 18, 0],
                    [0.38, 0.62, 0.76, 0.24, 90, 1],
                ];
                for (const [x0, xw, y0, yh, count, bias] of regions) {
                    for (let i = 0; i < count; i++) {
                        let u = rand();
                        if (bias) {
                            u = bias > 0 ? Math.sqrt(u) : u * u;
                        }
                        const x = (x0 + xw * (bias < 0 ? 1 - u : u)) * width;
                        const y = (y0 + yh * rand()) * height;
                        ctx.globalAlpha = 0.35 + rand() * 0.6;
                        ctx.fillStyle = '#fff';
                        ctx.beginPath();
                        ctx.arc(x, y, radius * (0.55 + rand() * 0.8), 0, Math.PI * 2);
                        ctx.fill();
                    }
                }
            };

            draw();
            let frame = 0;
            new ResizeObserver(() => {
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(draw);
            }).observe(canvas);
        },
    }),

    // 포트폴리오 스토리 슬라이더 (Swiper). 슬라이드가 바뀌면 문구가 아래에서 올라옴 (GSAP)
    storySlider: () => {
        let swiper = null; // Alpine 반응형 프록시에 넣으면 Swiper 가 깨지므로 클로저에 보관
        let mm = null;

        return {
            index: 0,
            count: 0,
            init() {
                const track = this.$refs.track;
                if (!track) {
                    return;
                }

                this.count = track.querySelectorAll('.swiper-slide').length;
                swiper = createSlider(track, {
                    rewind: true,
                    speed: reducedMotion() ? 0 : 700,
                    grabCursor: true,
                    watchOverflow: true,
                    on: {
                        slideChange: (instance) => {
                            this.index = instance.activeIndex;
                            this.enter(instance.slides[instance.activeIndex]);
                        },
                    },
                });

                // 섹션이 처음 화면에 들어올 때 첫 슬라이드 문구가 올라옴
                mm = animate(() => {
                    gsap.from(swiper.slides[0].querySelectorAll('.story__lead, .story__info, .story__word'), {
                        autoAlpha: 0,
                        y: 40,
                        duration: 0.9,
                        stagger: 0.12,
                        ease: 'power3.out',
                        scrollTrigger: { trigger: this.$el, start: 'top 70%', once: true },
                    });
                });
            },
            enter(slide) {
                if (!slide || reducedMotion()) {
                    return;
                }
                gsap.fromTo(
                    slide.querySelectorAll('.story__lead, .story__info, .story__word'),
                    { autoAlpha: 0, y: 40 },
                    { autoAlpha: 1, y: 0, duration: 0.8, stagger: 0.1, ease: 'power3.out', overwrite: true },
                );
                gsap.fromTo(slide.querySelector('.story__bg'), { scale: 1.08 }, { scale: 1, duration: 1.4, ease: 'power2.out', overwrite: true });
            },
            go(to) {
                if (to < this.index) {
                    swiper?.slidePrev();
                } else {
                    swiper?.slideNext();
                }
            },
            label() {
                return `${pad(this.index + 1)} / ${pad(this.count)}`;
            },
            destroy() {
                mm?.revert();
                swiper?.destroy(true, true);
            },
        };
    },

    // Tech Stack 마퀴: Swiper autoplay(delay 0) + loop + freeMode 로 일정한 속도로 흐르고, 올리면 멈추며 끌어서 넘길 수 있음
    techMarquee: () => {
        let swiper = null;
        let trigger = null;

        return {
            init() {
                const reduced = reducedMotion();
                swiper = createSlider(this.$el, {
                    modules: [modules.Autoplay, modules.FreeMode],
                    loop: true,
                    slidesPerView: 'auto',
                    spaceBetween: 24,
                    speed: 5500,
                    freeMode: { enabled: true, momentum: false },
                    allowTouchMove: true,
                    grabCursor: true,
                    keyboard: { enabled: false },
                    a11y: { enabled: false },
                    autoplay: reduced ? false : { delay: 0, disableOnInteraction: false, pauseOnMouseEnter: true },
                });

                // 화면 밖에서는 멈춰 자원을 아낌
                if (!reduced) {
                    trigger = ScrollTrigger.create({
                        trigger: this.$el,
                        start: 'top bottom',
                        end: 'bottom top',
                        onToggle: (self) => (self.isActive ? swiper.autoplay.start() : swiper.autoplay.stop()),
                    });
                }
            },
            destroy() {
                trigger?.kill();
                swiper?.destroy(true, true);
            },
        };
    },

    // 서비스 목록: 항목에 올리거나 누르면 오른쪽 상세가 바뀜
    serviceList: (count = 5) => ({
        active: 0,
        count,
        set(index) {
            if (index === this.active) {
                return;
            }
            this.active = index;
            // 오른쪽 이미지가 살짝 출렁이며 바뀐 항목을 알림 (GSAP)
            if (!reducedMotion()) {
                gsap.fromTo(
                    this.$el.querySelector('.service__visual img'),
                    { scale: 1.05, rotate: index % 2 ? 0.6 : -0.6 },
                    { scale: 1, rotate: 0, duration: 0.9, ease: 'elastic.out(1, 0.6)', overwrite: true },
                );
            }
        },
        label() {
            return `${pad(this.active + 1)} / ${pad(this.count)}`;
        },
        lit() {
            return `${((this.active + 1) / this.count) * 100}%`;
        },
    }),

    // 견적문의 폼: fetch 로 접수하고 칸별 오류를 보여 줌 (JS 가 없으면 일반 POST + redirect)
    inquiryForm: () => ({
        sending: false,
        message: '',
        tone: 'ok',
        errors: {},
        async submit(event) {
            const form = event.target;
            this.sending = true;
            this.message = '';
            this.errors = {};

            try {
                const data = await sendJson(form.action, { body: Object.fromEntries(new FormData(form)) });
                this.tone = 'ok';
                this.message = data.message;
                form.reset();
            } catch (error) {
                this.tone = 'error';
                if (error.status === 422) {
                    this.errors = Object.fromEntries(
                        Object.entries(error.data.errors ?? {}).map(([field, messages]) => [field, messages[0]]),
                    );
                    this.message = '입력한 내용을 확인해 주세요.';
                    form.querySelector('[aria-invalid="true"]')?.focus();
                } else if (error.status === 429) {
                    this.message = '잠시 후 다시 시도해 주세요.';
                } else {
                    this.message = '문의를 접수하지 못했습니다. 잠시 후 다시 시도해 주세요.';
                }
            } finally {
                this.sending = false;
            }
        },
    }),
};
