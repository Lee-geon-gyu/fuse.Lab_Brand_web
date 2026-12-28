// site/home 기능의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';
import { reducedMotion, ScrollTrigger } from '../lib/motion';
import { createSlider, modules } from '../lib/slider';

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

/** 슬로건 점 배치. extra 를 주면 시안 점 뒤에 작고 흐린 점을 그 배수만큼 더함 */
function scatterDots(width, height, extra = 0) {
    const rand = seeded(1093);
    // 시안 점: 지름 5~6px 로 거의 고르고 연회색(불투명 0.6~0.8)
    const radius = Math.max(1, (width / 1920) * 2.6);
    // [x 시작, x 폭, y 시작(위·아래 가장자리), y 폭(음수면 위로), 개수, 짙어지는 방향]. 가장자리에서 멀어질수록 드물어져 끝선이 안 생김
    const regions = [
        [0, 0.65, 0, 0.13, 70, -1],
        [0.35, 0.38, 0, 0.08, 8, 0],
        [0.55, 0.45, 1, -0.19, 90, 1],
    ];
    const dots = [];
    for (let layer = 0; layer <= extra; layer++) {
        for (const [x0, xw, y0, yh, count, bias] of regions) {
            for (let i = 0; i < count; i++) {
                let u = rand();
                if (bias) {
                    u = bias > 0 ? Math.sqrt(u) : u * u;
                }
                dots.push({
                    x: (x0 + xw * (bias < 0 ? 1 - u : u) + (rand() + rand() - 1) * 0.2) * width,
                    y: (y0 + yh * 1.9 * rand() ** 1.7) * height,
                    alpha: (0.6 + rand() * 0.2) * (layer ? 0.5 : 1),
                    r: radius * (0.95 + rand() * 0.2) * (layer ? 0.5 : 1),
                    color: [0.8, 0.8, 0.8],
                });
            }
        }
    }

    return dots;
}

export default {
    // 랜딩 전체 연출. 움직임 줄이기 설정이면 불러오지 않고 정지 화면 그대로 둠
    homeStage: () => {
        let unmount = null;

        return {
            async init() {
                if (reducedMotion()) {
                    return;
                }
                try {
                    const { mountStage } = await import('./stage');
                    unmount = await mountStage(this.$el, { scatter: scatterDots });
                } catch (error) {
                    document.documentElement.classList.remove('is-intro');
                    console.warn('[stage]', error);
                }
            },
            destroy() {
                unmount?.();
            },
        };
    },

    // 히어로 모션: 움직임 줄이기 설정이면 정지 이미지, 화면 밖이면 iframe 의 그리기를 멈춰 GPU 를 아낌
    heroMotion: () => {
        let paused = false;
        let resume = null;
        let trigger = null;
        let timer = 0;

        return {
            reduced: false,
            light: false,
            init() {
                const query = window.matchMedia('(prefers-reduced-motion: reduce)');
                this.reduced = query.matches;
                query.addEventListener('change', (event) => (this.reduced = event.matches));

                trigger = ScrollTrigger.create({
                    trigger: this.$el,
                    start: 'top bottom+=200',
                    end: 'bottom top-=200',
                    onToggle: (self) => {
                        paused = !self.isActive;
                        if (!paused) {
                            resume?.();
                            resume = null;
                        }
                    },
                });
                paused = !trigger.isActive;
            },
            // iframe 을 내렸다 다시 만들면 돌아올 때 검은 화면이 보이므로, 문서는 두고 다음 프레임 요청만 붙잡아 둠
            hold(frame) {
                const view = frame.contentWindow;
                const request = view.requestAnimationFrame.bind(view);
                view.requestAnimationFrame = (callback) => {
                    if (!paused) {
                        return request(callback);
                    }
                    resume = () => request(callback);

                    return 0;
                };
                this.tone(view);
            },
            // 모션이 밝은 장면(PLAN·DESIGN)이면 위에 얹힌 흰 글자와 헤더를 어두운 색으로 바꿈
            tone(view) {
                clearInterval(timer);
                timer = setInterval(() => {
                    const light = !paused && ['A2', 'B'].includes(view.MG?.now?.beat);
                    this.light = light;
                    const under = this.$root.getBoundingClientRect().bottom > 80 && !this.$root.hasAttribute('data-covered');
                    document.documentElement.toggleAttribute('data-hero-light', light && under);
                }, 80);
            },
            destroy() {
                clearInterval(timer);
                trigger?.kill();
            },
        };
    },

    // 슬로건 배경의 흩어진 점 (시안 Dot field). 연출이 켜지면 같은 점을 WebGL 이 이어받음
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
                ctx.fillStyle = '#ccc';
                for (const { x, y, r, alpha } of scatterDots(width, height)) {
                    ctx.globalAlpha = alpha;
                    ctx.beginPath();
                    ctx.arc(x, y, r, 0, Math.PI * 2);
                    ctx.fill();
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

    // 포트폴리오 스토리 슬라이더 (Swiper, 끌어서 넘김. 시안에 화살표·번호 없음)
    storySlider: () => {
        let swiper = null; // Alpine 반응형 프록시에 넣으면 Swiper 가 깨지므로 클로저에 보관

        return {
            init() {
                const track = this.$refs.track;
                if (!track) {
                    return;
                }

                swiper = createSlider(track, {
                    // 마지막과 처음이 이어짐. 두 장 이하면 이어 붙일 장이 모자라 되감기로 둠
                    loop: track.querySelectorAll('.swiper-slide').length > 2,
                    rewind: track.querySelectorAll('.swiper-slide').length === 2,
                    speed: reducedMotion() ? 0 : 700,
                    grabCursor: true,
                    watchOverflow: true,
                });
                // 화면 밖 슬라이드의 링크로 초점이 들어가면 트랙이 밀리므로 보이는 장만 열어 둠
                const slides = [...track.querySelectorAll('.swiper-slide')];
                const sync = () => {
                    const at = slides.map((slide) => [...slide.querySelectorAll('a')].indexOf(document.activeElement)).find((i) => i >= 0);
                    slides.forEach((slide, i) => (slide.inert = i !== swiper.realIndex));
                    if (at !== undefined) slides[swiper.realIndex].querySelectorAll('a')[at]?.focus({ preventScroll: true });
                };
                swiper.on('realIndexChange', sync);
                sync();
            },
            destroy() {
                swiper?.destroy(true, true);
            },
        };
    },

    // Tech Stack 줄: 끌어서 넘김 (Swiper freeMode + loop)
    techMarquee: () => {
        let swiper = null;

        return {
            init() {
                swiper = createSlider(this.$el, {
                    modules: [modules.FreeMode, modules.Autoplay],
                    loop: true,
                    speed: 5200,
                    autoplay: reducedMotion() ? false : { delay: 0, disableOnInteraction: false },
                    slidesPerView: 'auto',
                    spaceBetween: 24,
                    freeMode: { enabled: true, momentum: false },
                    grabCursor: true,
                    keyboard: { enabled: false },
                    a11y: { enabled: false },
                });
            },
            destroy() {
                swiper?.destroy(true, true);
            },
        };
    },

    // 서비스 목록: 항목에 올리거나 누르면 오른쪽 상세가 바뀜
    serviceList: (count = 5) => ({
        active: 0,
        count,
        // 바코드가 찬 비율 (0~1)
        fill: 1 / count,
        set(index) {
            if (index === this.active) {
                return;
            }
            this.active = index;
            this.fill = (index + 1) / this.count;
            this.$root.dispatchEvent(new CustomEvent('service-change', { detail: index }));
        },
        label() {
            return `${pad(this.active + 1)} / ${pad(this.count)}`;
        },
        lit() {
            return `${this.fill * 100}%`;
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
                    // 오류 표시는 다음 갱신에서 붙으므로 그 뒤에 첫 오류 칸으로 옮김
                    this.$nextTick(() => form.querySelector('[aria-invalid="true"]')?.focus());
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
