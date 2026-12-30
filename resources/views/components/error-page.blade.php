{{--
    Pantalla de error con el estilo de la home: la ilustración a la izquierda (components/illustrations/error.blade.php) y el texto a la derecha. La usan todas las de resources/views/errors/.
    Propiedades: `codigo` (404, 500...), `titulo`, `mensaje`, `ver_boton_volver` (false para no mostrar "Volver").
    Slots: `extra` (texto o avisos debajo del mensaje) y `acciones`
    (si se pasa, reemplaza los botones de siempre: "Ir al inicio" y "Volver").

    Es una página completa e independiente (no usa layouts.app): un error puede venir de la base de datos o
    de la sesión, y esta pantalla no tiene que depender de ellas. No poner acá nada que consulte datos.
    Para cambiar colores o tipografía, los tokens están en resources/css/app.css.
--}}
@props([
    'codigo',
    'titulo',
    'mensaje',
    'ver_boton_volver' => true,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-favicon />
        <title>{{ $titulo }} | {{ config('loteo.mails.nombre') }}</title>
        <meta name="robots" content="noindex">

        {{-- Si todavía no se compilaron los estilos (npm run build), la pantalla igual se muestra, sin diseño. --}}
        @if (file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
            @vite(['resources/css/app.css', 'resources/scss/app.scss'])
        @endif
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-slate-50 flex flex-col">

            <nav class="bg-white border-b border-gray-100">
                <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 h-16 flex items-center">
                    <a href="{{ url('/') }}" aria-label="Ir al inicio">
                        <x-brand-logo />
                    </a>
                </div>
            </nav>

            <main class="relative overflow-hidden flex-1 flex items-center">
                <div class="absolute inset-0 hero-grid opacity-20" aria-hidden="true"></div>
                <div class="hero-blur hero-blur-1" aria-hidden="true"></div>

                <div class="relative z-10 w-full max-w-5xl mx-auto px-5 sm:px-6 py-12 md:py-20 grid md:grid-cols-2 gap-10 md:gap-16 items-center">

                    <div class="relative flex justify-center items-center">
                        {{-- Mancha orgánica clarita detrás de la ilustración (índigo-100). Es irregular a propósito y está dibujada para esta ilustración: sube arriba a la izquierda (a la altura del triángulo), baja hacia la derecha y es más ancha abajo (donde está la persona).
                             Tamaño y posición por pantalla: sin prefijo es el celular, sm: tablet chica y md: en adelante (cuando la imagen va al costado del texto). Forma: el path; color: text-blue-100. --}}
                        <svg class="absolute w-[50%] sm:w-[40%] -translate-y-6 -translate-x-4 md:w-[85%] md:-translate-x-12 md:-translate-y-10 max-w-none h-auto text-blue-100" aria-hidden="true" viewBox="0 0 500 500" fill="currentColor">
                            <path d="M150 28C215 20 300 70 380 120C450 163 490 215 482 290C474 372 420 452 320 484C220 516 100 490 52 408C14 342 40 270 36 206C32 130 88 36 150 28Z"/>
                        </svg>
                        <x-illustrations.error class="relative w-48 sm:w-64 md:w-full max-w-sm h-auto" />
                    </div>

                    <div class="text-center md:text-left">
                        <h1 class="font-display text-4xl lg:text-5xl font-black text-slate-800 mb-4">{{ $codigo }} - {{ $titulo }}</h1>

                        <p class="text-slate-600 text-lg max-w-xl mx-auto md:mx-0">{{ $mensaje }}</p>

                        @isset($extra)
                            <p class="text-slate-500 text-sm mt-3">{{ $extra }}</p>
                        @endisset

                        <div class="flex flex-wrap justify-center md:justify-start gap-4 mt-8">
                            @isset($acciones)
                                {{ $acciones }}
                            @else
                                <x-ui.button size="lg" :href="url('/')">Ir al inicio</x-ui.button>
                                @if ($ver_boton_volver)
                                    <x-ui.button size="lg" variant="outline" onclick="history.back()">Volver</x-ui.button>
                                @endif
                            @endisset
                        </div>

                        <p class="text-slate-500 text-sm mt-10">
                            Si el problema sigue, escribinos a
                            <a href="mailto:{{ config('loteo.mails.contacto') }}" class="font-semibold text-brand-strong hover:underline">{{ config('loteo.mails.contacto') }}</a>.
                        </p>
                    </div>
                </div>
            </main>
        </div>

        @include('layouts.footer')
    </body>
</html>
