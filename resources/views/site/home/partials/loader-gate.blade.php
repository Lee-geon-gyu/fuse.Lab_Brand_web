{{-- 첫 페인트 전에 로더 표시 여부를 정함: 세션 첫 방문만. 뒤로 가기·해시 진입·움직임 줄이기에서는 건너뜀. 스크립트가 멈춰도 9초 뒤에는 걷힘 --}}
<script>
    (() => {
        try {
            const nav = performance.getEntriesByType('navigation')[0];
            const skip = location.hash || (nav && nav.type === 'back_forward') || matchMedia('(prefers-reduced-motion: reduce)').matches || sessionStorage.getItem('fuselab-intro');
            sessionStorage.setItem('fuselab-intro', '1');
            if (skip) return;
            document.documentElement.classList.add('is-intro');
            setTimeout(() => document.documentElement.classList.remove('is-intro'), 9000);
        } catch (error) {}
    })();
</script>
