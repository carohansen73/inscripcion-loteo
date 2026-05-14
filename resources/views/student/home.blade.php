<x-app-layout>
    {{-- <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Bienvenido') }}
        </h2>
    </x-slot> --}}

    {{-- <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @foreach ($scholarships as $scholarship)

                <div class="bg-white overflow-hidden shadow-xs sm:rounded-lg">
                    <div onclick="createInscription({{ $scholarship->id }})" style="cursor:pointer;" class="p-6 text-gray-900">

                        <div class="p-6 text-gray-900">
                            {{ $scholarship->type }}
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
    </div> --}}








 {{-- Sección 1: Hero --}}
    <x-hero-home />




 {{-- Sección 3: Cards de inscripciones --}}
    <x-inscription-cards-2 :scholarships="$scholarships" />




 {{-- Sección 4: Contacto (reutilizable en otras vistas) --}}
    <x-contact-form title="¿Tenés dudas?" action="/becas/contacto" />









    {{-- @push('scripts')
        <script type="module" src="{{ Vite::asset('resources/js/inscription.js') }}"></script>
    @endpush --}}

    @vite(['resources/js/inscription.js'])

    {{-- @vite(['resources/js/simulador.js', 'resources/css/simulador.css']) --}}
</x-app-layout>
