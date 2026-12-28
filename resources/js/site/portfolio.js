// site/portfolio 기능의 Alpine 컴포넌트 { 이름: factory }
import { reducedMotion } from '../lib/motion';
import { createSlider, modules } from '../lib/slider';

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

            const html = await res.text();
            const before = this.$refs.grid.children.length;
            this.$refs.grid.insertAdjacentHTML('beforeend', html);
            this.$dispatch('portfolio-added', [...this.$refs.grid.children].slice(before));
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

/** 화면 전체 연출. 움직임 줄이기 설정이면 불러오지 않고 정지 화면 그대로 둠 */
const stage = (load) => () => {
    let unmount = null;

    return {
        async init() {
            if (reducedMotion()) {
                return;
            }
            try {
                const root = this.$el;
                const mount = await load();
                unmount = await mount(root);
            } catch (error) {
                document.documentElement.classList.remove('is-pf-intro');
                console.warn('[stage]', error);
            }
        },
        destroy() {
            unmount?.();
        },
    };
};

const portfolioStage = stage(() => import('./stage/portfolio').then((module) => module.mountPortfolio));
const portfolioDetailStage = stage(() => import('./stage/portfolio-detail').then((module) => module.mountPortfolioDetail));

/** 단어 마퀴: 화면 폭과 상관없이 초당 같은 거리로 흐름 */
const portfolioMarquee = () => {
    const PIXELS_PER_SECOND = 110;
    let swiper = null;

    return {
        init() {
            if (reducedMotion()) {
                return;
            }
            const el = this.$el;
            const pace = () => (el.querySelector('.swiper-slide').offsetWidth / PIXELS_PER_SECOND) * 1000;
            swiper = createSlider(el, {
                modules: [modules.Autoplay],
                loop: true,
                speed: pace(),
                autoplay: { delay: 0, disableOnInteraction: false },
                slidesPerView: 'auto',
                allowTouchMove: false,
                keyboard: { enabled: false },
                a11y: { enabled: false },
                on: { resize: (self) => (self.params.speed = pace()) },
            });
        },
        destroy() {
            swiper?.destroy(true, true);
        },
    };
};

export default { portfolioList, portfolioStage, portfolioDetailStage, portfolioMarquee };
