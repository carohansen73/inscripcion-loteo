{{-- Campo de texto de varias líneas. `dark` para fondos oscuros (contacto). --}}
@props([
    'dark' => false,
])

@php
    $classes = 'w-full text-sm rounded-xl px-4 py-3 focus:outline-none transition-colors resize-none '
        .($dark
            ? 'bg-neutral-800 border border-neutral-700 text-neutral-200 placeholder-neutral-500 focus:border-brand'
            : 'bg-white border border-slate-300 text-slate-800 placeholder-slate-400 focus:border-brand');
@endphp

<textarea {{ $attributes->merge(['rows' => 4, 'class' => $classes]) }}>{{ $slot }}</textarea>
