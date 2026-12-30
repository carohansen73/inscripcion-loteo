<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="¿Quién puede ser tu fiador?">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Tiene que cumplir los mismos requisitos que vos.</li>
                    <li>No puede ser jubilado ni pensionado.</li>
                    <li>No puede ser una de las personas que figuran como compradoras del lote.</li>
                    <li>Si se atrasan 2 cuotas, la Municipalidad le reclama el pago.</li>
                </ul>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

        <form novalidate class="space-y-8" data-paso-fiador data-siguiente="{{ route('inscripcion.paso', $paso->siguiente()) }}">
            <p data-form-message role="alert" hidden class="rounded-lg p-3 text-sm"></p>

            <fieldset data-form-body class="space-y-8">
                <x-inscripcion.persona />

                <section data-no-enviar class="space-y-4 border-t border-slate-200 pt-6">
                    <h3 class="font-display text-lg font-bold text-secondary">Ingresos del fiador</h3>

                    <div data-lista-ingresos class="space-y-4"></div>

                    <template data-plantilla-ingreso>
                        <x-inscripcion.ingreso base="ingresos[__j__]" />
                    </template>

                    <x-ui.button type="button" variant="outline" data-agregar-ingreso>+ Agregar otro ingreso</x-ui.button>
                </section>
            </fieldset>

            {{-- Los archivos todavía no se guardan. --}}
            <div data-no-enviar>
            <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf"
                :documentos="['fiador_dni_frente' => 'DNI (frente)', 'fiador_dni_dorso' => 'DNI (dorso)', 'fiador_ingresos' => 'Comprobante de ingresos']" />
            </div>

            <x-inscripcion.botones :paso="$paso" guardar />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/fiador.js')
    @endpush
</x-app-layout>
