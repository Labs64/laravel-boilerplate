import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.scss',
                'resources/js/account.js',
                'resources/js/admin.js',
                'resources/js/dashboard.js',
                'resources/js/forms.js',
                'resources/js/passkeys.js',
                'resources/js/sample-users.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        // docker-compose.yml sets both: inside Docker the dev server must listen on all
        // interfaces, while the browser still reaches it on localhost.
        host: process.env.VITE_HOST || 'localhost',
        port: Number(process.env.VITE_PORT) || 5173,
        strictPort: true,
        hmr: { host: 'localhost' },
        watch: { ignored: ['**/storage/**', '**/vendor/**'] },
    },
    build: {
        // ECharts is large but only loaded on the dashboard.
        chunkSizeWarningLimit: 700,
    },
});
