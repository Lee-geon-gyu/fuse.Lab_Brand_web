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
        // 도커(node 서비스)에서 띄울 때 브라우저가 접속할 주소
        host: '0.0.0.0',
        hmr: { host: 'localhost' },
        watch: {
            usePolling: process.env.VITE_POLLING === '1',
            interval: 300,
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
