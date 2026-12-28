// 키보드 초점 (모든 진입점 공용): 창이 열리면 안으로 옮기고, Tab 이 창 밖으로 새지 않게 하고, 닫히면 연 자리로 돌려줌
const DIALOG = '[role="dialog"][aria-modal="true"]';
const FOCUSABLE = 'a[href], button, input:not([type="hidden"]), select, textarea, [tabindex]';

export const focusables = (root) => [...root.querySelectorAll(FOCUSABLE)].filter((el) => el.tabIndex >= 0 && !el.matches(':disabled') && !el.closest('[inert]') && el.checkVisibility());

/** Tab 을 root 안에서 돌림 */
export function cycle(root, event) {
    const list = focusables(root);
    if (!list.length) return event.preventDefault();
    const [first, last] = [list[0], list.at(-1)];
    const outside = !root.contains(document.activeElement);
    if (outside || document.activeElement === (event.shiftKey ? first : last)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    }
}

/** 진입점에서 Alpine 을 시작한 뒤 한 번 호출 */
export function startFocus() {
    // 본문에 tabindex 를 늘 붙여 두면 빈 곳만 눌러도 본문이 초점을 받아 Tab 이 헤더를 건너뛰므로 이동할 때만 붙임
    document.querySelector('.skip-link')?.addEventListener('click', () => {
        const main = document.getElementById('content');
        main.tabIndex = -1;
        main.addEventListener('blur', () => main.removeAttribute('tabindex'), { once: true });
        main.focus();
    });

    const dialogs = [...document.querySelectorAll(DIALOG)];
    if (!dialogs.length) return;
    let origin = null;
    document.addEventListener('focusin', ({ target }) => {
        if (!target.closest(`${DIALOG}, .fp`)) origin = target;
    });

    for (const dialog of dialogs) {
        let shown = dialog.checkVisibility();
        new MutationObserver(() => {
            const now = dialog.style.display !== 'none' && dialog.checkVisibility();
            if (now === shown) return;
            shown = now;
            if (now && !dialog.contains(document.activeElement)) focusables(dialog)[0]?.focus();
            else if (!now && (document.activeElement === document.body || dialog.contains(document.activeElement))) origin?.focus({ preventScroll: true });
        }).observe(dialog, { attributes: true, attributeFilter: ['style'] });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || event.defaultPrevented) return;
        const dialog = dialogs.findLast((el) => el.checkVisibility());
        if (dialog) cycle(dialog, event);
    });
}
