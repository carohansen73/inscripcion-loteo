<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="Cuánto se necesita ganar">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Como mínimo, el sueldo de un administrativo categoría 2 de la Municipalidad (35 horas semanales).</li>
                    <li>Tus ingresos suman el 100% y los de tu grupo familiar, el 50%.</li>
                    <li>La cuota no puede superar el 35% del total.</li>
                </ul>
                <p class="font-medium text-slate-800">Qué presentar según tu trabajo</p>
                <ul class="list-disc space-y-1 pl-5">
                    <li><strong>Relación de dependencia:</strong> los últimos 3 recibos de sueldo y, al menos, 2 años de antigüedad sin interrupciones.</li>
                    <li><strong>Autónomo o monotributista:</strong> certificación contable de los últimos 3 meses y, al menos, 2 años de inscripción.</li>
                    <li><strong>Trabajo informal:</strong> declaración de tus ingresos con dos testigos que no sean de tu grupo familiar. Si el testigo es tu empleador, alcanza con uno.</li>
                </ul>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

        <form novalidate class="space-y-8" data-paso-ingresos data-siguiente="{{ route('inscripcion.paso', $paso->siguiente()) }}">
            <p data-form-message role="alert" hidden class="rounded-lg p-3 text-sm"></p>

            <p class="text-slate-600">Cargá todos tus trabajos o actividades, cada uno por separado.</p>

            <fieldset data-form-body class="space-y-4">
                <legend class="sr-only">Ingresos</legend>

                <div data-lista-ingresos class="space-y-4"></div>

                <template data-plantilla-ingreso>
                    <x-inscripcion.ingreso base="ingresos[__j__]" />
                </template>

                <x-ui.button type="button" variant="outline" data-agregar-ingreso>+ Agregar otro ingreso</x-ui.button>
            </fieldset>

            {{-- Los archivos todavía no se guardan. --}}
            <div data-no-enviar>
            <x-inscripcion.documentos :documentos="['certificacion_ingresos' => 'Certificación de ingresos', 'planilla_testigos' => 'Planilla de testigos (solo trabajadores informales)']" />
            </div>

            <x-inscripcion.botones :paso="$paso" guardar />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/ingresos.js')
    @endpush
</x-app-layout>
