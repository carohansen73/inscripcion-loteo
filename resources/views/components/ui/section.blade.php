{{-- Franja de página. Tonos: plain (sin fondo), muted (gris claro), dark (oscura, esquinas superiores redondeadas). --}}
@props([
    'tone' => 'plain',
])

@php
    $tones = [
        'plain' => '',
        'muted' => 'bg-slate-100 py-12',
        'dark' => 'bg-neutral-950 rounded-t-3xl px-5 md:px-16 pt-16 mt-12',
    ];
@endphp

<section {{ $attributes->merge(['class' => $tones[$tone] ?? $tones['plain']]) }}>
    {{ $slot }}
</section>
