import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/scss/app.scss',
                'resources/js/app.js',
                'resources/js/pages/identity-step.js',
                'resources/js/pages/paso-estudios.js',
                'resources/js/pages/paso-familiar.js',
                'resources/js/pages/paso-extra.js',
                'resources/js/pages/paso-revisar.js',
                'resources/js/pages/cuenta.js',
            ],
            refresh: true,
        }),

    ],
     server: {
        host: '127.0.0.1', // 🔥 SOLO DEV
        port: 5173,
        strictPort: true,
        cors: {
            // Desde qué direcciones se puede abrir el sitio con `npm run dev`: el host virtual de Laragon y `php artisan serve`.
            origin: ['http://inscripcionbecas.local', 'http://127.0.0.1:8000', 'http://localhost:8000'],
        },
    },
});
