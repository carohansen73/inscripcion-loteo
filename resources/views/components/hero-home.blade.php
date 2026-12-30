{{--
    HERO DE LA HOME (lo primero que se ve en la página de inicio).

    Una sola familia de colores (azul y celeste, como el cielo de la foto).

    DÓNDE TOCAR:
      · Textos          -> el bloque "TEXTOS" de acá abajo.
      · Foto            -> public/img/hero-panorama.jpg y sus versiones livianas hero-panorama-{800,1280,2000}.webp (si se cambia, cambiar todas)
      · Diseño          -> las clases de Tailwind del bloque "DISEÑO".
--}}

{{-- ============================== TEXTOS ============================== --}}
@php
    $etiqueta = 'Inscripción al sorteo de lotes municipales';
    $descripcion = 'Un lote municipal para construir tu vivienda única. Completá tu solicitud online o acercate a la oficina.';

    // Tarjeta de abajo: [ícono, título, detalle]
    $garantias = [
        ['M2.25 12l9-9 9 9M4.5 9.75V21h5.25v-6h4.5v6h5.25V9.75', 'Requisitos claros', 'Las mismas condiciones para todas las personas.'],
        ['M21 21l-4.35-4.35M18 10.5a7.5 7.5 0 11-15 0 7.5 7.5 0 0115 0z', 'Seguimiento de tu solicitud', 'Consultá en qué estado está tu inscripción.'],
        ['M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'Sorteo ante escribano', 'Con listado público de inscripciones aprobadas.'],
    ];
@endphp

{{-- ============================== DISEÑO ============================== --}}
<section class="bg-gradient-to-b from-sky-100 via-sky-50 to-white pb-10 text-slate-800">

    <div class="mx-auto max-w-3xl px-5 pt-12 text-center sm:px-8 lg:pt-16">
        <p class="text-sm font-semibold uppercase tracking-widest text-brand">{{ $etiqueta }}</p>

        <h1 class="mt-4 font-display text-4xl font-black leading-tight text-secondary sm:text-6xl">
            Tu casa empieza <span class="text-brand">acá.</span>
        </h1>

        <p class="mx-auto mt-5 max-w-xl text-lg text-slate-600">{{ $descripcion }}</p>

        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            <x-ui.button :href="route('register')" class="text-center sm:px-8 sm:py-4 sm:text-base">Quiero inscribirme →</x-ui.button>
            <x-ui.button href="#requisitos" variant="outline" class="!bg-white text-center sm:px-8 sm:py-4 sm:text-base">Ver requisitos</x-ui.button>
        </div>
    </div>

    {{-- El borde de arriba de la foto (cielo) y el de abajo se funden con el fondo --}}
    <img src="{{ asset('img/hero-panorama.jpg') }}" alt="Plaza San Martín de Tres Arroyos, con el monumento ecuestre"
        srcset="{{ asset('img/hero-panorama-800.webp') }} 800w, {{ asset('img/hero-panorama-1280.webp') }} 1280w, {{ asset('img/hero-panorama-2000.webp') }} 2000w"
        sizes="(min-width: 1024px) max(100vw, 1320px), (min-width: 640px) max(100vw, 735px), max(100vw, 590px)"
        width="2000" height="874" fetchpriority="high"
        class="mt-2 h-64 w-full object-cover object-bottom sm:h-80 lg:h-[36rem] [mask-image:linear-gradient(to_bottom,transparent,black_22%,black_92%,transparent)]">

    <div class="relative mx-auto max-w-5xl px-5 sm:px-8">
        <ul class="grid divide-y divide-slate-100 rounded-2xl bg-white shadow-lg md:grid-cols-3 md:divide-x md:divide-y-0">
            @foreach ($garantias as [$icono, $titulo, $detalle])
                <li class="flex items-start gap-3 p-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-100 text-brand">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="{{ $icono }}"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-secondary">{{ $titulo }}</h2>
                        <p class="text-sm text-slate-600">{{ $detalle }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
