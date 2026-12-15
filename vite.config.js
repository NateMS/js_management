import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        // Reached through devdoor at vite.js-management.test; this origin goes
        // into public/hot, so modules and HMR load over https, never as mixed
        // content.
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        origin: 'https://vite.js-management.test',
        hmr: {
            protocol: 'wss',
            host: 'vite.js-management.test',
            clientPort: 443,
        },
        cors: {
            origin: 'https://js-management.test',
        },
    },
});
