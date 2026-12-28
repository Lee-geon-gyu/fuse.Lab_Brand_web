import Alpine from 'alpinejs';

// 화면 전환 효과를 쓰지 않는 화면(오류 화면 등)으로 넘어가면 효과만 취소되므로 콘솔 오류로 남기지 않음
for (const type of ['pageswap', 'pagereveal']) {
    window.addEventListener(type, ({ viewTransition }) => {
        viewTransition?.ready.catch(() => {});
        viewTransition?.finished.catch(() => {});
    });
}

/**
 * 영역 진입점(site/admin/customer)에서 Alpine 컴포넌트를 등록한 뒤 한 번만 호출
 * @param {Record<string, Function>} components Alpine.data 로 등록할 컴포넌트
 */
export function startAlpine(components = {}) {
    for (const [name, factory] of Object.entries(components)) {
        Alpine.data(name, factory);
    }
    window.Alpine = Alpine;
    Alpine.start();
}

const EXPIRED = {
    401: '로그인이 끝났습니다. 다시 로그인해 주세요.',
    419: '화면을 오래 열어 두어 보안 확인이 끝났습니다. 새로고침해 주세요.',
};

/** CSRF 토큰을 붙인 JSON 요청 */
export async function sendJson(url, { method = 'POST', body } = {}) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const res = await fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': token ?? '',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw Object.assign(new Error(EXPIRED[res.status] ?? data.message ?? '요청을 처리하지 못했습니다.'), { status: res.status, data });
    }
    return data;
}
