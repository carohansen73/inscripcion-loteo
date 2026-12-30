import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/scss/app.scss',
                'resources/js/app.js',
                'resources/js/pages/datos.js',
                'resources/js/pages/declaraciones.js',
                'resources/js/pages/fiador.js',
                'resources/js/pages/grupo-familiar.js',
                'resources/js/pages/ingresos.js',
                'resources/js/pages/revisar.js',
            ],
            refresh: true,
        }),

    ],
     server: {
        host: '127.0.0.1', // 🔥 SOLO DEV
        port: 5173,
        strictPort: true,
        cors: {
            // Desde qué direcciones se puede abrir el sitio con `npm run dev`: `php artisan serve` y hosts locales (.test / .local).
            origin: [/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/, /^https?:\/\/[\w.-]+\.(test|local)$/],
        },
    },
});
