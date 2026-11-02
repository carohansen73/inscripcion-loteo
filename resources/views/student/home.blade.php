{{-- Home pública (sin sesión). Con sesión se muestra student/panel. --}}
<x-app-layout>
    <x-hero-home />

    <x-scholarship-cards :cards="$cards" />

    {{-- Contacto (reutilizable en otras vistas) --}}
    <x-contact-form />
</x-app-layout>
