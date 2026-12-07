import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/site.js', 'resources/js/customer.js', 'resources/js/admin.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        // 기본은 윈도우에서 직접 실행 (localhost 에만 열림)
        // 도커 node 서비스는 --host 0.0.0.0 으로 띄우므로 브라우저가 접속할 주소를 localhost 로 고정
        hmr: { host: 'localhost' },
        watch: {
            usePolling: process.env.VITE_POLLING === '1',
            interval: 300,
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
