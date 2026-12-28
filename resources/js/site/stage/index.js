// 랜딩 모션 전체. home.js 가 메인 화면에서만 불러옴 (다른 화면의 번들에는 들어가지 않음)
import { contactScene, ditherScene, guideScene, teamScene, techScene } from './closing';
import { cloudJobs } from './cloud';
import { loadDots } from './dots';
import { heroScene, sloganScene } from './intro';
import { playLoader } from './loader';
import { gsap, revealHeadings, ScrollTrigger } from './scene';
import { processScene, serviceScene, storyScene } from './work';

/** 무거운 준비(도트 SVG 해석·3D 모양 계산·사진 디코딩)를 한가한 시간에 하나씩 나눠 함 */
function warmUp(root) {
    const art = root.querySelectorAll('.process__art img, .team__eclipse, .dither__cell img, .contact img[src*="dither"]');
    const jobs = [
        ...new Set([...art].map((img) => img.getAttribute('src'))),
    ].map((src) => () => loadDots(src).catch(() => null)).concat(cloudJobs, [...root.querySelectorAll('.step__media img')].map((img) => () => {
        img.loading = 'eager';
        img.decode().catch(() => null);
    }));
    const idle = window.requestIdleCallback ?? ((run) => setTimeout(run, 60));
    const next = async () => {
        await jobs.shift()?.();
        if (jobs.length && root.isConnected) {
            idle(next);
        }
    };
    idle(next);
}

/**
 * @param {HTMLElement} root `.home`
 * @param {{ scatter: Function }} options scatter 는 슬로건 점 배치 (정지 화면과 같은 함수를 씀)
 * @returns {Promise<() => void>} 모두 정리하는 함수
 */
export async function mountStage(root, { scatter }) {
    await playLoader(root);
    await document.fonts.ready;

    const scenes = [heroScene, (el) => sloganScene(el, scatter), storyScene, processScene, serviceScene, techScene, teamScene, guideScene, ditherScene, contactScene];
    // 한 장면이 실패해도 나머지는 살리고, 실패한 섹션은 정지 화면 그대로 둠
    const cleanups = scenes.map((scene) => {
        try {
            return scene(root);
        } catch (error) {
            console.warn('[stage]', error);

            return () => {};
        }
    });
    const headings = gsap.context(() => revealHeadings(root));
    ScrollTrigger.refresh();
    warmUp(root);

    return () => {
        cleanups.forEach((cleanup) => cleanup());
        headings.revert();
    };
}
