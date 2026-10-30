<x-app-layout>
    <x-hero-home />

    <x-scholarship-cards :scholarships="$scholarships" />

    {{-- Contacto (reutilizable en otras vistas) --}}
    <x-contact-form />
</x-app-layout>
