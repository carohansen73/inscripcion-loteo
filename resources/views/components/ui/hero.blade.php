{{--
    Marco del hero: grilla de fondo, manchas de color, ilustración y cinta de mensajes.
    Slots: badge, title, description, actions, illustration. `marquee` es la lista de textos de la cinta.
    Los estilos de las manchas y la cinta están en resources/scss/app.scss (.hero-*, .marquee-*).
--}}
@props([
    'marquee' => [],
])

<section {{ $attributes->merge(['class' => 'hero-section relative overflow-hidden text-slate-800']) }}>

    <div class="absolute inset-0 hero-grid opacity-20" aria-hidden="true"></div>

    <div class="container mx-auto px-8 md:px-16 py-10 relative z-10 bg-gradient-to-r from-amber-50 to-indigo-50">
        <div class="hero-blur hero-blur-1" aria-hidden="true"></div>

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

        @isset($illustration)
            {{ $illustration }}
        @endisset

        <div class="grid lg:grid-cols-3 gap-4 items-center z-10">
            <div class="md:col-span-2">
                <div class="grid md:grid-cols-3 gap-2 items-start">
                    <div class="md:col-span-2">
                        @isset($badge)
                            <div class="mb-4">{{ $badge }}</div>
                        @endisset

                        <h1 class="font-display text-6xl lg:text-7xl font-black mb-4">{{ $title }}</h1>
                    </div>
                </div>

                @isset($description)
                    <p class="text-slate-600 text-lg max-w-xl mb-6">{{ $description }}</p>
                @endisset

                @isset($actions)
                    <div class="flex flex-wrap gap-4">{{ $actions }}</div>
                @endisset
            </div>
        </div>
    </div>

    @if (count($marquee))
        <div class="marquee-wrapper bg-brand z-50" aria-hidden="true">
            <div class="marquee-content">
                {{-- La lista se repite para que la cinta se vea continua al desplazarse. --}}
                @foreach ([...$marquee, ...$marquee] as $text)
                    <span class="mx-12"> • {{ $text }}</span>
                @endforeach
            </div>
        </div>
    @endif
</section>
