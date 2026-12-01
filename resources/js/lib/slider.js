// 슬라이드는 Swiper 로 통일. 필요한 모듈만 넘겨 씀
import Swiper from 'swiper';
import { A11y, Autoplay, FreeMode, Keyboard, Mousewheel, Navigation, Pagination } from 'swiper/modules';
import 'swiper/css';

export const modules = { A11y, Autoplay, FreeMode, Keyboard, Mousewheel, Navigation, Pagination };

/**
 * Swiper 생성. 기본으로 접근성(A11y)·키보드 조작을 켜고 한국어 안내 문구를 씀
 * @param {HTMLElement} el `.swiper` 요소
 * @param {import('swiper/types').SwiperOptions} options
 */
export function createSlider(el, options = {}) {
    return new Swiper(el, {
        modules: [A11y, Keyboard, ...(options.modules ?? [])],
        keyboard: { enabled: true, onlyInViewport: true },
        a11y: {
            prevSlideMessage: '이전 슬라이드',
            nextSlideMessage: '다음 슬라이드',
            firstSlideMessage: '첫 번째 슬라이드',
            lastSlideMessage: '마지막 슬라이드',
            paginationBulletMessage: '{{index}}번 슬라이드로 이동',
        },
        ...options,
    });
}
