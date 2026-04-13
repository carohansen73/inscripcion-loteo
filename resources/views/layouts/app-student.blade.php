<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 ">
            @include('layouts.navigation')

{{--------------- PRUEBA TAILWIND 4 FUNCIONANDO -----------------}}
            <div class="max-w-sm mx-auto mt-10">
                <div class="bg-white/70 backdrop-blur-lg border border-gray-200 rounded-2xl p-6 shadow-xl">
                    <h2 class="text-xl font-bold mb-2">Card moderna</h2>
                    <p class="text-gray-600">Esto usa blur + transparencias</p>
                    <button class="mt-4 px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg transition">
                        Botón
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 p-6">
                <div class="bg-red-400 h-20 rounded"></div>
                <div class="bg-green-400 h-20 rounded"></div>
                <div class="bg-blue-400 h-20 rounded"></div>
                <div class="bg-yellow-400 h-20 rounded"></div>
            </div>













{{-- ----------------- FIN PRUEBA ------------------ --}}

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow-sm">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        @stack('scripts')
    </body>
</html>
