// admin/core: 인증·공통 화면의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';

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
