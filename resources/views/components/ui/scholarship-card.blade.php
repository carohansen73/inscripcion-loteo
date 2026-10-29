{{--
    Tarjeta de una beca o trámite. Tonos: brand, accent, neutral.
    El ícono decorativo va en el slot `icon`. Si se le pasa `onclick`, la tarjeta se comporta como botón
    (accesible con teclado).
--}}
@props([
    'tone' => 'brand',
    'image',
    'tag',
    'title',
    'description',
    'period' => null,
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

        <x-ui.badge :tone="$style['badge']" class="mb-2 mt-4">{{ $tag }}</x-ui.badge>

        <h3 class="text-xl font-semibold text-slate-800 mb-1">{{ $title }}</h3>
        <p class="text-sm text-slate-600 mb-4">{{ $description }}</p>

        @if ($period)
            <p class="text-xs text-slate-500">Período de inscripción</p>
            <p class="text-sm font-medium text-slate-800 mb-4">{{ $period }}</p>
        @endif
    </div>

    @isset($icon)
        <div class="absolute -bottom-3 -right-3 -rotate-12 pointer-events-none {{ $style['icon'] }}">
            {{ $icon }}
        </div>
    @endisset
</div>
