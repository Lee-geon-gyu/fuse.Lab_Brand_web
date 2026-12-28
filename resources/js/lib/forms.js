// 폼 공통 동작 (고객 포털·관리자): 저장 결과로 현재 방문 기록을 바꿔치기, 중복 제출 방지, 작성 중 이탈 확인
const dirty = new Set();
let leaving = false;

const isPost = (form) => form.method.toLowerCase() === 'post';

/** 폼 없이 상태만 가진 편집기(핀 의견 등)가 작성 중임을 알릴 때 씀 */
export function markDirty(key, on = true) {
    dirty[on ? 'add' : 'delete'](key);
}

/** 결과 화면이 이미 이전 기록에 있으면 그 기록 (목록 → 수정 → 저장 → 목록처럼 같은 화면이 두 번 쌓이지 않게 함) */
function earlierEntry(href) {
    const nav = window.navigation;
    const current = nav?.currentEntry?.index ?? -1;

    return nav?.entries().slice(0, Math.max(0, current)).findLast((entry) => entry.url === href && !entry.sameDocument);
}

async function go(location, push) {
    leaving = true;
    const target = new URL(location, window.location.href);
    if (push) {
        window.location.assign(target);

        return;
    }
    // 검증 실패·같은 화면 저장은 지금 자리에서 다시 불러옴 (예전에 열었던 같은 화면으로 건너뛰지 않게)
    const stay = target.pathname + target.search === window.location.pathname + window.location.search;
    const earlier = stay ? null : earlierEntry(target.href);
    if (earlier) {
        try {
            await window.navigation.traverseTo(earlier.key).committed;

            return;
        } catch {
            // 기록으로 돌아가지 못하면 아래에서 바꿔치기
        }
    }
    const here = new URL(window.location.href);
    window.location.replace(target);
    // 해시만 다르거나 같은 주소면 replace 가 다시 불러오지 않음
    if (target.pathname === here.pathname && target.search === here.search && target.hash) {
        window.location.reload();
    }
}

async function send(form, submitter) {
    const action = submitter?.hasAttribute('formaction') ? submitter.formAction : (form.getAttribute('action') || window.location.href);
    const body = new FormData(form, submitter);
    form.dataset.sending = '1';
    form.setAttribute('aria-busy', 'true');
    try {
        const res = await fetch(action, { method: 'POST', body, headers: { 'X-Replace-History': '1', Accept: 'text/html' }, credentials: 'same-origin' });
        const data = res.headers.get('Content-Type')?.includes('json') ? await res.json() : null;
        if (data?.location) {
            go(data.location, form.hasAttribute('data-push'));

            return;
        }
        const reason = { 401: '로그인이 끝났습니다. 다시 로그인해 주세요.', 403: '권한이 없습니다.', 404: '이미 지워졌거나 없는 항목입니다.', 413: '파일이 너무 큽니다.', 419: '화면을 오래 열어 두어 보안 확인이 끝났습니다. 내용을 복사해 두고 새로고침해 주세요.', 429: '요청이 많습니다. 잠시 후 다시 시도해 주세요.' };
        notify(reason[res.status] ?? '처리하지 못했습니다. 잠시 후 다시 시도해 주세요.');
    } catch {
        notify('연결이 끊겨 보내지 못했습니다. 입력한 내용은 그대로 있습니다.');
    }
    delete form.dataset.sending;
    form.removeAttribute('aria-busy');
}

/** 화면 아래에 뜨는 안내. 내용을 잃지 않도록 화면은 그대로 둠 */
export function notify(message) {
    document.querySelector('.form-notice')?.remove();
    const box = document.createElement('div');
    box.className = 'form-notice';
    box.setAttribute('role', 'alert');
    const text = document.createElement('p');
    text.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = '닫기';
    close.addEventListener('click', () => box.remove());
    box.append(text, close);
    document.body.append(box);
}

/**
 * 진입점에서 한 번 호출. data-native 폼은 브라우저 기본 제출, data-push 폼은 결과를 새 기록으로 쌓음(목록에서 바로 만들기), data-guard 폼은 고친 뒤 떠나면 확인을 띄움
 */
export function startForms() {
    // Alpine·onsubmit 의 확인 창이 먼저 돌고, 취소된 제출은 건드리지 않도록 window 의 버블 단계에서 받음
    window.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !isPost(form) || form.hasAttribute('data-native') || form.target === '_blank') {
            return;
        }
        event.preventDefault();
        const others = [...dirty].some((key) => key !== form);
        if (others && !window.confirm('이 화면에 저장하지 않은 다른 내용이 있습니다. 그대로 진행하면 사라집니다. 계속할까요?')) {
            return;
        }
        if (!form.dataset.sending) {
            send(form, event.submitter);
        }
    });

    // 검증 오류로 다시 열린 화면의 복원된 입력도 아직 저장되지 않은 내용임
    document.querySelectorAll('form[data-guard]').forEach((form) => {
        if (form.querySelector('[aria-invalid="true"]')) {
            dirty.add(form);
        }
    });

    const touch = (event) => {
        const form = event.target.form ?? event.target.closest?.('form');
        if (event.isTrusted && form?.hasAttribute('data-guard')) {
            dirty.add(form);
        }
    };
    document.addEventListener('input', touch);
    document.addEventListener('change', touch);

    window.addEventListener('beforeunload', (event) => {
        if (!leaving && dirty.size) {
            event.preventDefault();
        }
    });
}
