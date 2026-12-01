// admin/pages: 서브페이지 편집 화면의 Alpine 컴포넌트 { 이름: factory }
export default {
    // 탭 전환 (주소의 ?tab= 도 함께 바꿔 새로고침해도 유지)
    pageEditor: ({ tab = 'slots' } = {}) => ({
        tab,

        show(name) {
            this.tab = name;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', name);
            window.history.replaceState(null, '', url);
        },

        // '기본값으로': 입력을 기본값으로 되돌림 (저장하면 기본값 사용으로 기록)
        resetSlot(field, value) {
            field.value = value ?? '';
            field.focus();
        },
    }),
};
