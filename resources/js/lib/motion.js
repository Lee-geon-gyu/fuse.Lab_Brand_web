// 화면 애니메이션은 GSAP 로 통일 (CSS transition 은 hover 등 단순 상태 변화에만)
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

/** 움직임 줄이기 설정 여부. true 면 애니메이션 없이 최종 상태만 보여 줄 것 */
export const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * gsap.matchMedia 로 감싼 애니메이션 등록. 움직임 줄이기 설정이면 실행하지 않고,
 * 화면 크기 조건이 바뀌면 GSAP 가 만든 tween·ScrollTrigger 를 자동 정리함
 * @param {(ctx: gsap.Context) => void | (() => void)} setup
 * @param {string} [query] 추가 미디어 조건 (예: '(min-width: 1024px)')
 */
export function animate(setup, query = '') {
    const mm = gsap.matchMedia();
    mm.add(query ? `(prefers-reduced-motion: no-preference) and ${query}` : '(prefers-reduced-motion: no-preference)', setup);
    return mm;
}

export { gsap, ScrollTrigger };
