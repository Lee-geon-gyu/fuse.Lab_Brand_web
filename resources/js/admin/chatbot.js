// admin/chatbot 기능의 Alpine 컴포넌트 { 이름: factory }
import { markDirty } from '../lib/forms';

/** 테마 색의 밝기 (0~1). 서버 ChatbotSettings::luminance 와 같은 식 */
function luminance(hex) {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
    return (0.299 * r + 0.587 * g + 0.114 * b) / 255;
}

export default {
    /**
     * 챗봇 설정 폼 + 실시간 Preview 상태
     * form.icon: 'f.' | 'AI' | '?' | '!' | 'custom'(업로드: customUrl 이 미리보기 주소)
     */
    chatbotSettings: ({ form, saved }) => ({
        form: { ...form },
        saved,
        hex: form.color.slice(1).toUpperCase(),
        fileName: '',

        get validHex() {
            return /^[0-9a-f]{6}$/i.test(this.hex);
        },

        get iconUrl() {
            return this.form.icon === 'custom' ? this.form.customUrl : '';
        },

        get iconLabel() {
            return this.form.icon === 'custom' ? '' : this.form.icon;
        },

        /** Preview 위젯의 테마 변수 (위젯 CSS 와 같은 변수) */
        get themeVars() {
            const color = this.form.color;
            const light = luminance(color) > 0.62;
            return `--cb-color: ${color}; --cb-on: ${light ? '#111111' : '#ffffff'}; --cb-fg: ${light ? '#111111' : color}`;
        },

        setColor(color) {
            this.form.color = color;
            this.hex = color.slice(1).toUpperCase();
        },

        init() {
            // HEX 입력: 6자리가 되면 Preview 에 반영
            this.$watch('hex', (value) => {
                const clean = value.replace(/[^0-9a-f]/gi, '').toUpperCase();
                if (clean !== value) {
                    this.hex = clean;
                    return;
                }
                if (this.validHex) this.form.color = `#${clean.toLowerCase()}`;
            });
        },

        pickFile(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (this.form.customUrl.startsWith('blob:')) URL.revokeObjectURL(this.form.customUrl);
            this.form.customUrl = URL.createObjectURL(file);
            this.form.icon = 'custom';
            this.fileName = file.name;
        },

        /** 마지막으로 저장한 값으로 되돌림 */
        cancel() {
            this.form = { ...this.saved };
            this.hex = this.saved.color.slice(1).toUpperCase();
            this.fileName = '';
            this.$refs.file.value = '';
            markDirty(this.$refs.file.form, false);
        },
    }),
};
