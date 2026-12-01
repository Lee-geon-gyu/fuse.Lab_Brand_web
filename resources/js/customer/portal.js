// customer/portal 기능의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';
import { animate, gsap } from '../lib/motion';
import { createSlider } from '../lib/slider';

export default {
    /**
     * 마이페이지 연출 (GSAP): 진행률 % 카운트, 단계 막대 채움, 구역 등장
     * 움직임 줄이기 설정이면 animate() 가 실행하지 않아 최종 모습 그대로 보임
     */
    portalPage: () => ({
        mm: null,

        init() {
            const root = this.$el;
            this.mm = animate(() => {
                const intro = gsap.timeline({ defaults: { ease: 'power3.out' } });
                intro.from('[data-intro] > div', { y: 24, autoAlpha: 0, duration: 0.8, stagger: 0.12 });

                const percent = root.querySelector('[data-count]');
                if (percent) {
                    const target = Number(percent.dataset.count);
                    const state = { value: 0 };
                    percent.textContent = '0%';
                    gsap.to(state, {
                        value: target,
                        duration: 1.6,
                        delay: 0.2,
                        ease: 'power2.out',
                        onUpdate: () => {
                            percent.textContent = `${Math.round(state.value)}%`;
                        },
                        onComplete: () => {
                            percent.textContent = `${target}%`;
                        },
                    });
                }

                const phases = root.querySelector('[aria-label="진행 단계"] ol');
                if (phases) {
                    gsap.from(phases.querySelectorAll('[data-phase-bar]'), {
                        scaleX: 0,
                        transformOrigin: 'left center',
                        duration: 0.9,
                        stagger: 0.1,
                        ease: 'power2.out',
                        scrollTrigger: { trigger: phases, start: 'top 92%', once: true },
                    });
                    gsap.from(phases.querySelectorAll('[data-phase-body]'), {
                        y: 16,
                        autoAlpha: 0,
                        duration: 0.7,
                        stagger: 0.08,
                        ease: 'power3.out',
                        scrollTrigger: { trigger: phases, start: 'top 92%', once: true },
                    });
                }

                root.querySelectorAll('#review > div, #files > div, #estimate > div').forEach((block) => {
                    gsap.from(block, {
                        y: 32,
                        autoAlpha: 0,
                        duration: 0.8,
                        ease: 'power3.out',
                        scrollTrigger: { trigger: block, start: 'top 90%', once: true },
                    });
                });
            });
        },

        destroy() {
            this.mm?.revert();
        },
    }),

    /** 로그인 · 회원가입 등장 연출 (GSAP): 폼 요소가 차례로 올라옴 */
    authPage: () => ({
        mm: null,
        init() {
            this.mm = animate(() => {
                gsap.from(this.$el.querySelectorAll('[data-auth-form] > *'), { y: 20, autoAlpha: 0, duration: 0.7, stagger: 0.07, ease: 'power3.out' });
                gsap.from(this.$el.querySelectorAll('[data-auth-visual] > p'), { y: 24, autoAlpha: 0, duration: 0.9, stagger: 0.12, delay: 0.2, ease: 'power3.out' });
            });
        },
        destroy() {
            this.mm?.revert();
        },
    }),

    /** ACTION 시안 미리보기: Swiper (넓은 화면은 한 줄에 다 들어가 넘기지 않음) */
    previewSlider: () => {
        let swiper = null; // Alpine 프록시에 넣으면 Swiper 가 깨지므로 클로저에 보관

        return {
            init() {
                swiper = createSlider(this.$el, { slidesPerView: 'auto', spaceBetween: 20, grabCursor: true, watchOverflow: true });
            },
            destroy() {
                swiper?.destroy(true, true);
            },
        };
    },

    /**
     * 회원가입 폼: 약관 전체 동의, 이메일 인증 코드 요청, 약관 보기 모달
     * @param {{ email: string, codeSent: boolean, terms: boolean, privacy: boolean, marketing: boolean, codeUrl: string }} config
     */
    registerForm: (config) => ({
        email: config.email,
        codeSent: config.codeSent,
        terms: config.terms,
        privacy: config.privacy,
        marketing: config.marketing,
        sending: false,
        note: '',
        noteError: false,
        modal: null,

        get allAgreed() {
            return this.terms && this.privacy && this.marketing;
        },

        toggleAll(on) {
            this.terms = this.privacy = this.marketing = on;
        },

        async requestCode() {
            if (this.sending) return;
            this.sending = true;
            this.note = '';
            try {
                const data = await sendJson(config.codeUrl, { body: { email: this.email } });
                this.codeSent = true;
                this.noteError = false;
                this.note = data.message;
            } catch (error) {
                this.noteError = true;
                this.note = error.data?.errors?.email?.[0] ?? error.message;
            } finally {
                this.sending = false;
            }
        },
    }),
};
