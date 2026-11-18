{{--
    HERO DE LA HOME (lo primero que se ve en la página de inicio). Todo está en este archivo.

    DÓNDE TOCAR:
      · Textos que se ven      -> el bloque "TEXTOS" de acá abajo (etiqueta, título, descripción, botones, cinta).
      · Ilustración            -> el bloque "ILUSTRACIÓN" (el dibujo en sí: components/illustrations/students.blade.php).
      · Tamaños, espacios      -> las clases de Tailwind del bloque "DISEÑO" (por ejemplo text-5xl del título).
      · Colores de las manchas -> resources/scss/app.scss (.hero-blur, .hero-blob).
--}}

{{-- ============================== TEXTOS ============================== --}}
@php
    // Etiqueta de arriba del título
    $etiqueta = 'INSCRIPCIONES ABIERTAS 2026–2027';

    // Descripción debajo del título
    $descripcion = 'Becas municipales para estudiantes de Tres Arroyos. Cobertura para estudio y transporte.';

    // Cinta violeta que se desplaza abajo de todo (dejar la lista vacía [] para no mostrarla)
    $cinta = ['BECA DE TRANSPORTE', 'SEGUIMIENTO ACADÉMICO', 'INSCRIPCIÓN HASTA 31/03', 'BECA DE ESTUDIO'];
@endphp

{{-- ============================== DISEÑO ============================== --}}
<section class="hero-section relative overflow-hidden text-slate-800">

    <div class="absolute inset-0 hero-grid opacity-20" aria-hidden="true"></div>

    <div class="container mx-auto px-5 sm:px-8 md:px-16 py-10 relative z-10 bg-gradient-to-r from-amber-50 to-indigo-50">
        <div class="hero-blur hero-blur-1" aria-hidden="true"></div>

        {{-- Mancha de color de la derecha (solo pantallas grandes) --}}
        <div class="hero-blob" aria-hidden="true">
            <svg viewBox="0 0 900 700" preserveAspectRatio="none">
                <path d="M900 0 L900 520 C860 590 760 560 690 520 C610 475 520 470 455 560 C390 650 280 700 180 600 C120 540 120 450 180 390 C250 320 265 240 205 150 C145 60 190 0 290 0 Z"/>
            </svg>
        </div>
        <svg width="0" height="0" aria-hidden="true">
            <defs>
                <linearGradient id="blobGradient" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#f472b6"/>
                    <stop offset="45%" stop-color="#a78bfa"/>
                    <stop offset="100%" stop-color="#818cf8"/>
                </linearGradient>
            </defs>
        </svg>

        {{-- ============================ ILUSTRACIÓN ============================ --}}
        {{-- Al costado del texto, solo en pantallas grandes (desde 1024 px) --}}
        <x-illustrations.students class="hidden lg:block absolute right-10 top-0" />

        <div class="grid lg:grid-cols-3 gap-4 items-center z-10">
            <div class="md:col-span-2">
                <div class="grid md:grid-cols-3 gap-2 items-start">
                    <div class="md:col-span-2">

                        <div class="mb-4">
                            <x-ui.badge outline>{{ $etiqueta }}</x-ui.badge>
                        </div>

                        {{-- Título: <br> es un salto de línea; "acá." va en otro color --}}
                        <h1 class="font-display text-5xl sm:text-6xl lg:text-7xl font-black mb-4">
                            Tu futuro <br>
                            empieza <br>
                            <span class="text-brand-light">acá.</span>
                        </h1>
                    </div>
                </div>

                <p class="text-slate-600 text-lg max-w-xl mb-6">{{ $descripcion }}</p>

                {{-- Botones: en celular van uno al lado del otro, chicos y del mismo ancho; desde 640 px, grandes --}}
                <div class="flex gap-3 sm:gap-4">
                    <x-ui.button href="#tramites" class="flex-1 sm:flex-none px-3 leading-tight text-center sm:px-6 sm:py-4 sm:text-base sm:rounded-2xl">Quiero mi beca →</x-ui.button>
                    <x-ui.button variant="outline" class="flex-1 sm:flex-none px-3 leading-tight text-center sm:px-6 sm:py-4 sm:text-base sm:rounded-2xl">Ver requisitos</x-ui.button>
                </div>

                {{-- Debajo de los botones, solo en tablet (de 768 a 1023 px). En celular no se muestra: para mostrarla, sacar "hidden md:block" --}}
                <div class="mt-10 hidden md:block lg:hidden">
                    <x-illustrations.students class="w-full max-w-sm h-auto mx-auto" />
                </div>
            </div>
        </div>
    </div>

    @if (count($cinta))
        <div class="marquee-wrapper bg-brand z-50" aria-hidden="true">
            <div class="marquee-content">
                {{-- La lista se repite para que la cinta se vea continua al desplazarse. --}}
                @foreach ([...$cinta, ...$cinta] as $texto)
                    <span class="mx-12"> • {{ $texto }}</span>
                @endforeach
            </div>
        </div>
    @endif
</section>
