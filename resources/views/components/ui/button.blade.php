{{--
    Botón de la identidad visual. Con `href` se dibuja como enlace, sin `href` como botón.
    Variantes: primary (indigo), outline (borde), gradient (rosa → indigo), danger (rojo: algo está mal y hay que corregirlo), libre (sin colores: se los pasa quien lo usa con `class`). Tamaños: md, lg.
    `shine` agrega el destello de luz al pasar el mouse (clase btn-shine en resources/css/app.css).
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'shine' => false,
])

@php
    $variants = [
        'primary' => 'bg-brand text-white hover:bg-brand-light',
        'outline' => 'border border-brand/20 text-slate-800 hover:bg-brand/10',
        'gradient' => 'bg-brand-gradient text-white hover:opacity-90',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'libre' => '', // sin colores propios: los pone quien lo usa con `class` (ej. el botón de las tarjetas, según el estado)
    ];

    $sizes = [
        'md' => 'px-5 py-3 text-sm rounded-xl',
        'lg' => 'px-6 py-4 rounded-2xl',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 font-semibold transition cursor-pointer '
        .'focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '
        .($sizes[$size] ?? $sizes['md'])
        .($shine ? ' btn-shine' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
