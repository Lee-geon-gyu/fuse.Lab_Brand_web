// admin/core: 인증·공통 화면의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';
import { markDirty } from '../lib/forms';

// data-touch: 입력 이벤트 없이 값을 바꾸는 버튼 (행을 지우는 버튼은 사라지기 전에 잡아야 해서 capture)
document.addEventListener(
    'click',
    (event) => {
        const button = event.target.closest?.('[data-touch]');
        const form = event.isTrusted && (button?.form ?? button?.closest('form'));
        if (form && form.hasAttribute('data-guard')) markDirty(form);
    },
    true,
);
// data-dirty: 검증에 실패해 입력값을 되살린 폼은 처음부터 작성 중
document.querySelectorAll('form[data-guard][data-dirty]').forEach((form) => markDirty(form));

export default {
    /** 회원가입 ID 중복확인. 입력이 바뀌면 결과를 지움 */
    idCheck: (url, initial = '') => ({
        loginId: initial,
        message: '',
        available: false,
        checking: false,

        reset() {
            this.message = '';
        },

        async check() {
            if (!this.loginId.trim()) {
                this.available = false;
                this.message = 'ID 를 입력해 주세요.';
                return;
            }
            this.checking = true;
            try {
                const data = await sendJson(`${url}?login_id=${encodeURIComponent(this.loginId.trim())}`, { method: 'GET' });
                this.available = data.available;
                this.message = data.message;
            } catch (error) {
                this.available = false;
                this.message = error.message;
            } finally {
                this.checking = false;
            }
        },
    }),
};
