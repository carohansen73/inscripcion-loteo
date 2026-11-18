{{-- Enlace del menú de arriba (escritorio). La sección donde estás se ve con fondo de color. Mismo estilo que responsive-nav-link y dropdown-link. --}}
@props(['active' => false])

@php
$classes = $active
            ? 'inline-flex items-center px-3 py-2 rounded-lg text-sm font-medium bg-indigo-50 text-brand-strong focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand transition duration-150 ease-in-out'
            : 'inline-flex items-center px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
