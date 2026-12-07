// 헤더: MENU 패널 열고 닫기 · 테마 표기 토글(DARK/LIGHT)
const THEME_KEY = 'fuselab-theme';

export default () => ({
    open: false,
    theme: 'dark',
    init() {
        try {
            this.theme = localStorage.getItem(THEME_KEY) === 'light' ? 'light' : 'dark';
        } catch {
            // 저장소를 쓸 수 없는 환경에서는 기본값 유지
        }
        document.documentElement.dataset.theme = this.theme;
    },
    // 패널 바깥을 누르면 닫히므로(@click.outside) 메뉴 버튼은 열기만 함
    show() {
        this.open = true;
    },
    close() {
        this.open = false;
    },
    toggleTheme() {
        this.theme = this.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = this.theme;
        try {
            localStorage.setItem(THEME_KEY, this.theme);
        } catch {
            // 저장하지 못해도 이번 방문에서는 표기가 바뀐 상태로 둠
        }
    },
});
