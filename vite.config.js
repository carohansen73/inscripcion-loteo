import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/scss/app.scss',
                'resources/js/app.js',
                'resources/js/studentProfile.js',
                'resources/js/parentProfile.js',
                'resources/js/inscription.js',
                'resources/js/utils.js',
            ],
            refresh: true,
        }),

    ],
     server: {
        host: '127.0.0.1', // 🔥 SOLO DEV
        port: 5173,
        strictPort: true,
        cors: {
            origin: 'http://inscripcionbecas.local',
        },
    },
});
