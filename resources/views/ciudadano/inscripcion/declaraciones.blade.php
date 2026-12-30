<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="text-slate-600">Subí cada declaración completada y firmada.</p>

        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="Cómo presentar las declaraciones">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Descargá e imprimí cada formulario.</li>
                    <li>Completalo de puño y letra y firmalo con tinta azul.</li>
                    <li>Escanealo y subí un PDF por cada declaración.</li>
                </ul>
                <p>Una declaración falsa deja sin efecto la inscripción.</p>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

        <form novalidate class="mt-8 space-y-8" data-paso-declaraciones data-siguiente="{{ route('inscripcion.paso', $paso->siguiente()) }}">
            <p data-form-message role="alert" hidden class="rounded-lg p-3 text-sm"></p>

            <x-inscripcion.documentos :documentos="[
                'ddjj_inmuebles' => 'Bienes inmuebles',
                'ddjj_planes_vivienda' => 'No ser beneficiario de planes de vivienda',
                'ddjj_ingresos' => 'Ingresos',
                'ddjj_garante' => 'Fiador',
                'ddjj_domicilio' => 'Constitución de domicilio',
                'ddjj_construccion' => 'Compromiso de construcción',
                'ddjj_forma_de_pago' => 'Aceptación de la forma de pago',
            ]" />
            <x-inscripcion.botones :paso="$paso" guardar />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/declaraciones.js')
    @endpush
</x-app-layout>
