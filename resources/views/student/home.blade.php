<x-app-layout>
    <x-hero-home />

    <x-scholarship-cards :scholarships="$scholarships" />

    {{-- Contacto (reutilizable en otras vistas) --}}
    <x-contact-form title="¿Tenés dudas?" action="/becas/contacto" />

    @vite(['resources/js/inscription.js'])
</x-app-layout>
