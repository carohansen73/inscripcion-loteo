{{--
    Tarjeta de una beca o trámite. Tonos: brand, accent, neutral.
    El ícono decorativo va en el slot `icon`. Si se le pasa `onclick`, la tarjeta se comporta como botón
    (accesible con teclado).
    Opcionales: `status` (etiqueta de estado, con `statusTone`), `actionLabel` con `actionUrl` (botón; sin URL
    queda deshabilitado) y `note` (aviso debajo del botón, por ejemplo "Abre el 01/12/2026").
--}}
@props([
    'tone' => 'brand',
    'image',
    'tag',
    'title',
    'description',
    'period' => null,
    'status' => null,
    'statusTone' => 'neutral',
    'actionLabel' => null,
    'actionUrl' => null,
    'note' => null,
])

@php
    $tones = [
        'brand' => ['border' => 'border-indigo-300', 'icon' => 'text-indigo-300', 'badge' => 'brand'],
        'accent' => ['border' => 'border-pink-300', 'icon' => 'text-pink-300', 'badge' => 'accent'],
        'neutral' => ['border' => 'border-gray-300', 'icon' => 'text-gray-300', 'badge' => 'neutral'],
    ];
    $style = $tones[$tone] ?? $tones['brand'];
    $interactive = $attributes->has('onclick');
@endphp

<div {{ $attributes
    ->merge($interactive ? ['role' => 'button', 'tabindex' => 0, 'onkeydown' => "if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }"] : [])
    ->class([
        'relative overflow-hidden rounded-2xl p-6 flex flex-col justify-between min-h-52 bg-slate-50 border-l-4 hover:shadow-lg',
        $style['border'],
        'cursor-pointer' => $interactive,
    ]) }}>
    <div class="relative z-10">
        <img class="rounded-base h-48 w-96 object-cover" src="{{ asset('img/'.$image) }}" alt="">

        <div class="mb-2 mt-4 flex flex-wrap gap-2">
            <x-ui.badge :tone="$style['badge']">{{ $tag }}</x-ui.badge>

            @if ($status)
                <x-ui.badge :tone="$statusTone">{{ $status }}</x-ui.badge>
            @endif
        </div>

        <h3 class="text-xl font-semibold text-slate-800 mb-1">{{ $title }}</h3>
        <p class="text-sm text-slate-600 mb-4">{{ $description }}</p>

        @if ($period)
            <p class="text-xs text-slate-500">Período de inscripción</p>
            <p class="text-sm font-medium text-slate-800 mb-4">{{ $period }}</p>
        @endif

        @if ($actionLabel)
            @if ($actionUrl)
                <x-ui.button :href="$actionUrl" shine>{{ $actionLabel }}</x-ui.button>
            @else
                <x-ui.button disabled class="opacity-50 cursor-not-allowed!">{{ $actionLabel }}</x-ui.button>
            @endif

            @if ($note)
                <p class="mt-2 text-xs text-slate-500">{{ $note }}</p>
            @endif
        @endif
    </div>

    @isset($icon)
        <div class="absolute -bottom-3 -right-3 -rotate-12 pointer-events-none {{ $style['icon'] }}">
            {{ $icon }}
        </div>
    @endisset
</div>
