// 헤더: MENU 패널 열고 닫기 · 아래로 스크롤하면 위로 접히고 위로 스크롤하면 내려옴 · 일정 길이 내려가면 뒤가 흐려짐
const TOP = 80; // 이 안에서는 항상 펼침 (헤더 높이)
const BLUR = 160; // 이만큼 내려가면 헤더 뒤를 흐리게 함
const SLACK = 12; // 이만큼 같은 방향으로 움직여야 바뀜 (손떨림 무시)
const JUMP = 400; // 한 번에 이보다 크게 움직이면 앵커·위치 맞춤이므로 방향으로 치지 않음

export default () => ({
    open: false,
    folded: false,
    blurred: window.scrollY > BLUR,

    init() {
        let before = window.scrollY;
        let moved = 0;
        window.addEventListener('scroll', () => {
            const limit = document.documentElement.scrollHeight - window.innerHeight;
            const now = Math.min(limit, Math.max(0, window.scrollY));
            const step = now - before;
            before = now;
            this.blurred = now > BLUR;
            if (now <= TOP) {
                moved = 0;
                this.fold(false);
            } else if (Math.abs(step) < JUMP) {
                moved = Math.sign(step) === Math.sign(moved) ? moved + step : step;
                if (Math.abs(moved) > SLACK) {
                    this.fold(moved > 0);
                }
            }
        }, { passive: true });
    },
    fold(on) {
        this.folded = on && !this.open;
        // 헤더 아래에 붙는 요소가 같이 움직이도록 알림 (--header-space)
        document.documentElement.toggleAttribute('data-header-folded', this.folded);
    },
    toggle() {
        this.open = !this.open;
    },
    close() {
        this.open = false;
    },
    /** 닫고 초점을 메뉴 버튼으로 돌려줌 (Esc · 닫기 버튼) */
    leave() {
        if (!this.open) return;
        this.close();
        this.$refs.menu.focus({ preventScroll: true });
    },
});
