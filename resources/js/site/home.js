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

export default {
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
                // 시안 점: 지름 5~6px 로 거의 고르고 연회색(불투명 0.6~0.8)
                const radius = Math.max(1, (width / 1920) * 2.6);

                // [x 시작, x 폭, y 시작, y 폭, 개수, 오른쪽(+1)/왼쪽(-1)으로 짙어지는 방향]
                const regions = [
                    [0, 0.65, 0, 0.13, 70, -1],
                    [0.35, 0.38, 0, 0.08, 8, 0],
                    [0.55, 0.45, 0.81, 0.19, 90, 1],
                ];
                for (const [x0, xw, y0, yh, count, bias] of regions) {
                    for (let i = 0; i < count; i++) {
                        let u = rand();
                        if (bias) {
                            u = bias > 0 ? Math.sqrt(u) : u * u;
                        }
                        const x = (x0 + xw * (bias < 0 ? 1 - u : u)) * width;
                        const y = (y0 + yh * rand()) * height;
                        ctx.globalAlpha = 0.6 + rand() * 0.2;
                        ctx.fillStyle = '#ccc';
                        ctx.beginPath();
                        ctx.arc(x, y, radius * (0.95 + rand() * 0.2), 0, Math.PI * 2);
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
                    rewind: true,
                    speed: reducedMotion() ? 0 : 700,
                    grabCursor: true,
                    watchOverflow: true,
                });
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
                    modules: [modules.FreeMode],
                    loop: true,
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
        set(index) {
            if (index === this.active) {
                return;
            }
            this.active = index;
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
