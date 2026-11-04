{{--
    Paso "Extra" (solo Estudio): vivienda, vehículo, ocupación e ingresos del alumno.
    La página solo dibuja el formulario vacío: los datos se cargan y se guardan desde el navegador con
    resources/js/pages/paso-extra.js (API: /api/inscription/extra, ver routes/api.php).

    Dónde tocar:
     - Qué campos se piden y sus reglas: ExtraRequest. Si agregás uno, también va en ExtraResource.
     - Opciones de vivienda: App\Enums\Housing.
--}}
<x-app-layout>
    <x-inscripcion.marco :marco="$marco" titulo="Información extra">
        <p class="mt-2 text-slate-600">Los campos con <span class="text-brand">*</span> son obligatorios.</p>

        <form id="extra-form" novalidate class="mt-8 space-y-8"
              data-api-url="{{ route('api.inscription.extra.show') }}"
              data-url-siguiente="{{ $marco['urlSiguiente'] }}"
              data-url-salida="{{ $marco['urlSalida'] }}">

            <p data-form-message role="status" class="rounded-xl px-4 py-3 text-sm" hidden></p>

            <fieldset class="grid gap-4 sm:grid-cols-2" disabled data-form-body>
                <legend class="sr-only">Información extra</legend>

                <x-ui.field name="housing" label="Vivienda" required>
                    <x-ui.select id="housing" name="housing">
                        <option value="">Seleccioná una opción</option>
                        @foreach ($viviendas as $vivienda)
                            <option value="{{ $vivienda->value }}">{{ $vivienda->label() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="has_vehicle" label="¿Tenés vehículo?" required>
                    <x-ui.select id="has_vehicle" name="has_vehicle">
                        <option value="">Seleccioná una opción</option>
                        <option value="1">Sí</option>
                        <option value="0">No</option>
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="occupation" label="Ocupación" required hint="Si no trabajás, escribí: no trabajo.">
                    <x-ui.input id="occupation" name="occupation" maxlength="255" />
                </x-ui.field>

                <x-ui.field name="declared_income" label="Ingresos mensuales (en pesos)" required
                            hint="Escribilos a mano, solo números. Si no tenés, poné 0.">
                    <x-ui.input id="declared_income" name="declared_income" inputmode="decimal" maxlength="14" />
                </x-ui.field>
            </fieldset>

            <x-inscripcion.documentos paso="extra" />

            <x-inscripcion.botones />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/paso-extra.js')
    @endpush
</x-app-layout>
