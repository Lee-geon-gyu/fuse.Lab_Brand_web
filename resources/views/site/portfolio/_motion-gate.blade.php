{{-- 첫 페인트 전에 등장할 요소를 가려 깜빡임을 막음. 뒤로 가기·움직임 줄이기에서는 건너뛰고, 스크립트가 멈춰도 4초 뒤에는 보임 --}}
<script>
    (() => {
        try {
            const nav = performance.getEntriesByType('navigation')[0];
            if ((nav && nav.type === 'back_forward') || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            document.documentElement.classList.add('is-pf-intro');
            setTimeout(() => document.documentElement.classList.remove('is-pf-intro'), 4000);
        } catch (error) {}
    })();
</script>
