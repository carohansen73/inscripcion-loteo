{{--
    Paso de madre, padre o el de Transporte (la misma pantalla para los tres: cambia $casillero).
    La página solo dibuja el formulario vacío: los datos se cargan y se guardan desde el navegador con
    resources/js/pages/paso-familiar.js (API: /api/inscription/family/{casillero}, ver routes/api.php).

    Dónde tocar:
     - Qué campos se piden y sus reglas: FamilyMemberRequest. Si agregás uno, también va en FamilyMemberResource.
     - Ausencia (madre/padre que no existe o falleció): solo si la beca la permite ($permiteAusencia).
     - Ocupación e ingresos: solo si la beca los exige ($pideIngresos).
--}}
<x-app-layout>
    <x-inscripcion.marco :marco="$marco" :titulo="$casillero->titulo()">
        <p class="mt-2 text-slate-600">Los campos con <span class="text-brand">*</span> son obligatorios.</p>

        <form id="family-form" novalidate class="mt-8 space-y-8"
              data-api-url="{{ route('api.family.show', $casillero->value) }}"
              data-url-siguiente="{{ $marco['urlSiguiente'] }}">

            <p data-form-message role="status" class="rounded-xl px-4 py-3 text-sm" hidden></p>

            {{-- Solo en Transporte: si el alumno menor carga a su madre o a su padre (o tutora o tutor). --}}
            @if ($vinculosParaElegir)
                <fieldset class="grid gap-4" disabled data-form-body>
                    <legend class="sr-only">¿A quién vas a cargar?</legend>

                    <p class="text-slate-600">
                        Como sos menor de edad, tenés que elegir a tu madre o a tu padre.
                        Si ya los cargaste en otra inscripción, vas a ver sus datos y no hace falta escribirlos de nuevo.
                        Si vivís con una tutora o un tutor, cargala o cargalo en la opción que corresponda.
                    </p>

                    <x-ui.field name="relationship" label="¿A quién vas a cargar?" required>
                        <x-ui.select id="relationship" name="relationship">
                            <option value="">Seleccioná una opción</option>
                            @foreach ($vinculosParaElegir as $opcion)
                                <option value="{{ $opcion->value }}">{{ $opcion->enPrimeraPersona() }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                </fieldset>
            @endif

            @if ($permiteAusencia)
                <fieldset class="grid gap-4" disabled data-form-body>
                    <legend class="sr-only">¿Vas a cargar sus datos?</legend>

                    <x-ui.field name="is_absent" label="¿Querés cargar los datos de esta persona?" required>
                        <x-ui.select id="is_absent" name="is_absent">
                            <option value="0">Sí, voy a cargar sus datos</option>
                            <option value="1">No, no la puedo cargar (no existe o falleció)</option>
                        </x-ui.select>
                    </x-ui.field>

                    <div data-seccion-ausencia hidden>
                        <x-ui.field name="absence_reason" label="Motivo" required
                                    hint="Abajo te pedimos el documento que lo acredita.">
                            <x-ui.select id="absence_reason" name="absence_reason">
                                <option value="">Seleccioná una opción</option>
                                @foreach ($motivos as $motivo)
                                    <option value="{{ $motivo->value }}">{{ $motivo->label() }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                    </div>
                </fieldset>
            @endif

            <div data-seccion-datos class="space-y-8">
                <fieldset class="grid gap-4 sm:grid-cols-2" disabled data-form-body>
                    <legend class="sr-only">Datos personales</legend>

                    <x-ui.field name="document_number" label="DNI" required hint="Solo números, sin puntos.">
                        <x-ui.input id="document_number" name="document_number" inputmode="numeric" maxlength="10" />
                    </x-ui.field>

                    <x-ui.field name="cuil" label="CUIL" required hint="Con o sin guiones. Tiene que coincidir con el DNI.">
                        <x-ui.input id="cuil" name="cuil" inputmode="numeric" maxlength="13" placeholder="20-12345678-6" />
                    </x-ui.field>

                    <x-ui.field name="first_name" label="Nombre" required>
                        <x-ui.input id="first_name" name="first_name" maxlength="100" />
                    </x-ui.field>

                    <x-ui.field name="last_name" label="Apellido" required>
                        <x-ui.input id="last_name" name="last_name" maxlength="100" />
                    </x-ui.field>

                    <x-ui.field name="birth_date" label="Fecha de nacimiento" required>
                        <x-ui.input id="birth_date" name="birth_date" type="date" />
                    </x-ui.field>

                    <x-ui.field name="sex" label="Sexo" required>
                        <x-ui.select id="sex" name="sex">
                            <option value="">Seleccioná una opción</option>
                            @foreach ($sexes as $sex)
                                <option value="{{ $sex->value }}">{{ $sex->label() }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field name="phone" label="Teléfono (opcional)" hint="Con código de área y sin 0 ni 15.">
                        <x-ui.input id="phone" name="phone" type="tel" inputmode="tel" maxlength="20" />
                    </x-ui.field>

                    <x-ui.field name="email" label="Email (opcional)">
                        <x-ui.input id="email" name="email" type="email" maxlength="255" />
                    </x-ui.field>
                </fieldset>

                <fieldset class="grid gap-4 sm:grid-cols-6" disabled data-form-body>
                    <legend class="text-lg font-semibold text-slate-800 mb-2 sm:col-span-6">Dónde vive</legend>

                    <x-ui.field name="street" label="Calle" required class="sm:col-span-4">
                        <x-ui.input id="street" name="street" maxlength="150" />
                    </x-ui.field>

                    <x-ui.field name="street_number" label="Número" required class="sm:col-span-2">
                        <x-ui.input id="street_number" name="street_number" maxlength="20" placeholder="S/N si no tiene" />
                    </x-ui.field>

                    <x-ui.field name="floor" label="Piso" class="sm:col-span-2">
                        <x-ui.input id="floor" name="floor" maxlength="10" />
                    </x-ui.field>

                    <x-ui.field name="apartment" label="Depto." class="sm:col-span-2">
                        <x-ui.input id="apartment" name="apartment" maxlength="10" />
                    </x-ui.field>

                    <x-ui.field name="postal_code" label="Código postal" class="sm:col-span-2">
                        <x-ui.input id="postal_code" name="postal_code" maxlength="10" />
                    </x-ui.field>

                    <x-ui.field name="city" label="Ciudad" required class="sm:col-span-6">
                        <x-ui.input id="city" name="city" maxlength="100" />
                    </x-ui.field>
                </fieldset>

                @if ($pideIngresos)
                    <fieldset class="grid gap-4 sm:grid-cols-2" disabled data-form-body>
                        <legend class="text-lg font-semibold text-slate-800 mb-2 sm:col-span-2">Trabajo e ingresos</legend>

                        <x-ui.field name="occupation" label="Ocupación" required hint="Si no trabaja, escribí: no trabaja.">
                            <x-ui.input id="occupation" name="occupation" maxlength="255" />
                        </x-ui.field>

                        <x-ui.field name="declared_income" label="Ingresos mensuales (en pesos)" required
                                    hint="Escribilos a mano, solo números. Si no tiene, poné 0.">
                            <x-ui.input id="declared_income" name="declared_income" inputmode="decimal" maxlength="14" />
                        </x-ui.field>
                    </fieldset>
                @endif
            </div>

            <x-inscripcion.documentos :paso="$casillero->value" />

            <x-inscripcion.botones />
        </form>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/paso-familiar.js')
    @endpush
</x-app-layout>
