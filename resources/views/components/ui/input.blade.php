{{-- Campo de texto de una línea. `dark` para fondos oscuros (contacto). `bloqueado` para un dato que se muestra pero no se edita acá (fondo gris y candado). --}}
@props([
    'dark' => false,
    'bloqueado' => false,
])

@php
    $classes = 'w-full text-sm rounded-xl px-4 py-3 focus:outline-none transition-colors '
        .($dark
            ? 'bg-neutral-800 border border-neutral-700 text-neutral-200 placeholder-neutral-500 focus:border-brand'
            : ($bloqueado
                ? 'bg-slate-100 border border-slate-200 text-slate-500 cursor-not-allowed'
                : 'bg-white border border-slate-300 text-slate-800 placeholder-slate-400 focus:border-brand'));
@endphp

<input {{ $attributes->merge(['type' => 'text', 'class' => $classes]) }}>
