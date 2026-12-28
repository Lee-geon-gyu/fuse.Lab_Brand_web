// 사용자 사이트 진입점 (layouts.site 기본)
import { startAlpine } from './lib/alpine';
import { startFocus } from './lib/focus';
import siteHeader from './site/header';
import home from './site/home';
import portfolio from './site/portfolio';
import chatbot from './site/chatbot';

startAlpine({ siteHeader, ...home, ...portfolio, ...chatbot });
startFocus();

// 첫 화면의 빈 곳을 누른 뒤 Tab 을 누르면 브라우저가 누른 자리부터 찾아 헤더를 건너뛰므로 맨 앞부터 시작하게 함
window.addEventListener('keydown', (event) => {
    const dialog = [...document.querySelectorAll('[role="dialog"][aria-modal="true"]')].some((el) => el.checkVisibility());
    const loading = document.documentElement.classList.contains('is-intro');
    if (event.key === 'Tab' && !loading && !event.shiftKey && !event.defaultPrevented && !dialog && document.activeElement === document.body && window.scrollY <= 80) {
        event.preventDefault();
        document.querySelector('.skip-link')?.focus();
    }
});
