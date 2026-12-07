// customer/portal 기능의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';
import { createSlider } from '../lib/slider';

export default {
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
