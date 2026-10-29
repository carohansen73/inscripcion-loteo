{{--
    Etiqueta chica. Tonos: brand, accent, neutral. Con `outline` lleva borde y un punto (como en el hero).
--}}
@props([
    'tone' => 'brand',
    'outline' => false,
])

@php
    $soft = [
        'brand' => 'bg-indigo-100 text-indigo-600',
        'accent' => 'bg-pink-100 text-pink-600',
        'neutral' => 'bg-slate-500/20 text-slate-600',
    ];

    $classes = $outline
        ? 'inline-flex items-center gap-2 border border-brand/40 rounded-full px-4 py-2 text-sm font-medium tracking-wide'
        : 'inline-block text-xs font-medium px-3 py-1 rounded-full '.($soft[$tone] ?? $soft['brand']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($outline)
        <span class="w-2 h-2 rounded-full bg-brand-light" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
