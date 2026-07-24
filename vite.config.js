import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from 'tailwindcss';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',        // accept network connections (uses localhost / ::)
        port: 5173,
        cors: true,        // adds Access-Control-Allow-Origin header
        hmr: {
            host: 'www.finlog.com', // the origin your browser uses
            protocol: 'ws',
        },
    },
});
