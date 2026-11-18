{{-- Enlace del menú desplegable de celular. Mismo estilo que nav-link y dropdown-link: la sección donde estás va con fondo de color. --}}
@props(['active' => false])

@php
$classes = $active
            ? 'block w-full px-3 py-2 rounded-lg text-start text-base font-medium bg-indigo-50 text-brand-strong focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand transition duration-150 ease-in-out'
            : 'block w-full px-3 py-2 rounded-lg text-start text-base font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
