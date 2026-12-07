// site/portfolio 기능의 Alpine 컴포넌트 { 이름: factory }

/**
 * 포트폴리오 목록의 'Load more +'.
 * 다음 페이지를 ?page=N&partial=1 로 받아 그리드 뒤에 이어 붙인다 (X-Has-More 헤더로 남은 항목 여부 확인)
 */
const portfolioList = ({ url, page, hasMore, shown }) => ({
    page,
    hasMore,
    shown,
    loading: false,
    failed: false,

    async more() {
        if (this.loading || !this.hasMore) {
            return;
        }
        this.loading = true;
        this.failed = false;

        try {
            const next = this.page + 1;
            const target = new URL(url, window.location.origin);
            target.searchParams.set('page', next);
            target.searchParams.set('partial', '1');

            const res = await fetch(target, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } });
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }

            this.$refs.grid.insertAdjacentHTML('beforeend', await res.text());
            this.page = next;
            this.hasMore = res.headers.get('X-Has-More') === '1';
            this.shown = this.$refs.grid.children.length;

            // 새로고침해도 불러온 만큼 유지되도록 주소의 page 를 맞춘다
            const here = new URL(window.location.href);
            here.searchParams.set('page', next);
            window.history.replaceState(null, '', here);
        } catch {
            this.failed = true;
        } finally {
            this.loading = false;
        }
    },
});

export default { portfolioList };
