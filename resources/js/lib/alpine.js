import Alpine from 'alpinejs';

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
        throw Object.assign(new Error(data.message ?? '요청을 처리하지 못했습니다.'), { status: res.status, data });
    }
    return data;
}
