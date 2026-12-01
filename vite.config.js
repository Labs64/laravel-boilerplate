import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.scss',
                'resources/js/admin.js',
                'resources/js/dashboard.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        // Inside Docker the dev server must listen on all interfaces (VITE_HOST=0.0.0.0),
        // while the browser still reaches it on localhost.
        host: process.env.VITE_HOST || 'localhost',
        port: 5173,
        strictPort: true,
        hmr: { host: 'localhost' },
        watch: { ignored: ['**/storage/**', '**/vendor/**'] },
    },
    build: {
        // ECharts is large but only loaded on the dashboard.
        chunkSizeWarningLimit: 700,
    },
});
