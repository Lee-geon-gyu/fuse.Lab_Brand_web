// 헤더: 모바일 메뉴 열고 닫기 · 테마 표기 토글(DARK/LIGHT)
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
    toggle() {
        this.open = !this.open;
        document.documentElement.classList.toggle('overflow-hidden', this.open);
    },
    close() {
        this.open = false;
        document.documentElement.classList.remove('overflow-hidden');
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
