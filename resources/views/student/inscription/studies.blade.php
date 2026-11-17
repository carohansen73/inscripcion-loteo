{{--
    Paso "Estudios". La página solo dibuja el formulario vacío: los datos se cargan y se guardan
    desde el navegador con resources/js/pages/paso-estudios.js (API: routes/api.php).

    Dónde tocar:
     - Qué campos se piden y sus reglas: StudiesRequest. Si agregás uno, también va en StudiesResource.
     - Año que cursa y ciudad: solo aparecen si rige Estudio ($pideAnioYCiudad).
     - Valor del pasaje: solo si pidió Transporte ($pidePasaje), aunque rija Estudio.
     - "Otra" institución: el campo del nombre se muestra solo cuando se elige esa opción.
--}}
<x-app-layout>
    <x-inscripcion.marco :marco="$marco" titulo="Tus estudios">
        <p class="mt-2 text-slate-600">Los campos con <span class="text-brand">*</span> son obligatorios.</p>

        <form id="studies-form" novalidate class="mt-8 space-y-8"
              data-api-url="{{ route('api.inscription.studies.show') }}"
              data-url-siguiente="{{ $marco['urlSiguiente'] }}">

            <p data-form-message role="status" class="rounded-xl px-4 py-3 text-sm" hidden></p>

            <fieldset class="grid gap-4 sm:grid-cols-2" disabled data-form-body>
                <legend class="sr-only">Estudios</legend>

                <x-ui.field name="career" label="Carrera, curso o taller" required class="sm:col-span-2">
                    <x-ui.input id="career" name="career" maxlength="255" />
                </x-ui.field>

                @if ($pideAnioYCiudad)
                    <x-ui.field name="career_year" label="Año que cursás" required hint="Por ejemplo: 2do año.">
                        <x-ui.input id="career_year" name="career_year" maxlength="30" />
                    </x-ui.field>

                    <x-ui.field name="establishment_city" label="Ciudad donde estudiás" required>
                        <x-ui.input id="establishment_city" name="establishment_city" maxlength="255" />
                    </x-ui.field>
                @endif

                <x-ui.field name="institution_id" label="Institución" required class="sm:col-span-2">
                    <x-ui.select id="institution_id" name="institution_id">
                        <option value="">Seleccioná una opción</option>
                        @foreach ($instituciones as $institucion)
                            <option value="{{ $institucion->id }}">{{ $institucion->name }}</option>
                        @endforeach
                        <option value="{{ \App\Models\Institution::OTRA }}">Otra (no está en la lista)</option>
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="institution_other" label="Nombre de la institución" required class="sm:col-span-2"
                            data-campo-otra hidden>
                    <x-ui.input id="institution_other" name="institution_other" maxlength="255" />
                </x-ui.field>

                @if ($pidePasaje)
                    <x-ui.field name="ticket_price" label="Valor del pasaje por viaje (en pesos)" required class="sm:col-span-2"
                                hint="Lo que cuesta un solo viaje, no el total del mes. Escribilo solo con números.">
                        <x-ui.input id="ticket_price" name="ticket_price" inputmode="decimal" maxlength="12" />
                    </x-ui.field>
                @endif
            </fieldset>

            <x-inscripcion.documentos paso="estudios" />

            <x-inscripcion.botones />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/paso-estudios.js')
    @endpush
</x-app-layout>
