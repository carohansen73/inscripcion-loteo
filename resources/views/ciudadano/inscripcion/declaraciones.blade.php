<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="mt-2 text-slate-600">Subí cada declaración completada y firmada.</p>

        <form novalidate class="mt-8 space-y-8">
            <x-inscripcion.documentos :documentos="[
                'ddjj_inmuebles' => 'Bienes inmuebles',
                'ddjj_planes_vivienda' => 'No ser beneficiario de planes de vivienda',
                'ddjj_ingresos' => 'Ingresos',
                'ddjj_garante' => 'Fiador',
                'ddjj_domicilio' => 'Constitución de domicilio',
                'ddjj_construccion' => 'Compromiso de construcción',
                'ddjj_forma_de_pago' => 'Aceptación de la forma de pago',
            ]" />
            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
