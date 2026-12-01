// site/chatbot 기능의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';
import { gsap, reducedMotion } from '../lib/motion';

const FAILED = '답변을 받지 못했어요. 잠시 후 다시 시도해 주세요.';

export default {
    /** 사용자 챗봇 위젯 (components/chatbot/widget). 대화는 서버가 session 으로 이어 줌 */
    chatbotWidget: () => ({
        open: false,
        sending: false,
        input: '',
        /** @type {{role: 'user'|'assistant', text: string, links?: {label: string, href: string}[]}[]} */
        messages: [],
        started: false,
        openUrl: '',
        messageUrl: '',

        init() {
            this.openUrl = this.$el.dataset.openUrl;
            this.messageUrl = this.$el.dataset.messageUrl;

            // 답변 작성 중 점 세 개 깜빡임 (GSAP). 관리자 미리보기에는 typing 영역이 없음
            let typing = null;
            this.$watch('sending', (on) => {
                typing?.kill();
                typing = null;
                const dots = this.$refs.typing?.querySelectorAll('i');
                if (!on || !dots?.length || reducedMotion()) return;
                typing = gsap.fromTo(dots, { opacity: 0.3 }, { opacity: 1, duration: 0.4, ease: 'sine.inOut', stagger: 0.15, repeat: -1, yoyo: true });
            });
        },

        async toggle() {
            this.open = !this.open;
            if (!this.open) return;
            await this.start();
            this.$nextTick(() => {
                this.$refs.input?.focus();
                this.scrollToEnd();
            });
        },

        /** 처음 열 때 한 번: 대화 생성(또는 이어받기) */
        async start() {
            if (this.started) return;
            this.started = true;
            try {
                const { messages } = await sendJson(this.openUrl);
                this.messages = messages;
            } catch {
                // 열기 실패해도 질문 전송 시 서버가 대화를 만들어 준다
            }
        },

        submit() {
            const text = this.input;
            this.input = '';
            return this.ask(text);
        },

        async ask(question) {
            const text = question.trim();
            if (!text || this.sending) return;

            this.sending = true;
            this.messages.push({ role: 'user', text });
            this.scrollToEnd();

            try {
                const { reply } = await sendJson(this.messageUrl, { body: { message: text } });
                this.messages.push({ role: 'assistant', text: reply.text, links: reply.links });
            } catch (error) {
                const message = error.status === 429 || error.status === 422 ? error.data?.message ?? error.message : FAILED;
                this.messages.push({ role: 'assistant', text: message });
            } finally {
                this.sending = false;
                this.scrollToEnd();
            }
        },

        /** 같은 페이지 안 링크(#contact 등)면 패널을 닫아 본문이 보이게 함 */
        followLink(href) {
            const url = new URL(href, location.href);
            if (url.pathname === location.pathname && url.hash) this.open = false;
        },

        scrollToEnd() {
            this.$nextTick(() => {
                const log = this.$refs.log;
                if (log) log.scrollTop = log.scrollHeight;
            });
        },
    }),
};

