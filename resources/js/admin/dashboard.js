// admin/dashboard: 대시보드 숫자 카운트 · 막대 그래프 등장 연출 (GSAP). 움직임 줄이기 설정이면 최종 값 그대로 둠
import { animate, gsap } from '../lib/motion';

/** 숫자 요소의 data-count(값)·data-decimals(소수 자리)를 0 에서 끌어올림. 접미사(%)는 요소 안 data-suffix 로 유지 */
function countUp(root) {
    root.querySelectorAll('[data-count]').forEach((el) => {
        const end = Number(el.dataset.count);
        const decimals = Number(el.dataset.decimals || 0);
        const suffix = el.dataset.suffix || '';
        const state = { value: 0 };
        el.textContent = `${(0).toFixed(decimals)}${suffix}`;
        gsap.to(state, {
            value: end,
            duration: 1.2,
            ease: 'power3.out',
            onUpdate: () => {
                el.textContent = `${state.value.toLocaleString('ko-KR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })}${suffix}`;
            },
            onComplete: () => {
                el.textContent = `${end.toLocaleString('ko-KR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })}${suffix}`;
            },
        });
    });
}

export function initDashboard() {
    const root = document.querySelector('[data-dashboard]');
    if (!root) return;

    animate(() => {
        countUp(root);

        // 막대는 아래에서 위로 자라고, 마지막(이번 달) 막대는 늦게 강조됨
        gsap.from(root.querySelectorAll('[data-bar]'), {
            scaleY: 0,
            transformOrigin: 'bottom',
            duration: 0.8,
            ease: 'power3.out',
            stagger: 0.05,
        });
        gsap.from(root.querySelectorAll('[data-bar-value]'), { opacity: 0, y: 8, duration: 0.4, delay: 0.9 });
        gsap.from(root.querySelectorAll('[data-progress]'), { width: 0, duration: 1, ease: 'power3.out', delay: 0.2 });
    });
}
