{{--
    Paso "Identidad". La página solo dibuja el formulario vacío: los datos se cargan y se guardan
    desde el navegador con resources/js/pages/identity-step.js (API: routes/api.php).
    Los atributos data-* le dicen al script a dónde hablar y a dónde ir después.
--}}
<x-app-layout>
    <x-ui.section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <a href="{{ route('panel') }}" class="text-sm text-slate-500 hover:text-brand">← Volver a Mi panel</a>

        <p class="mt-4 text-sm font-medium text-brand">Inscripción</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-800">Tus datos</h1>
        <p class="mt-2 text-slate-600">Los campos con <span class="text-brand">*</span> son obligatorios.</p>

        <form id="identity-form" novalidate class="mt-8 space-y-8"
              data-api-url="{{ route('api.inscription.identity.show') }}"
              data-exit-url="{{ route('panel') }}">

            <p data-form-message role="status" class="rounded-xl px-4 py-3 text-sm" hidden></p>

            <fieldset class="grid gap-4 sm:grid-cols-2" disabled data-form-body>
                <legend class="sr-only">Datos personales</legend>

                <x-ui.field name="document_number" label="DNI">
                    <x-ui.input id="document_number" name="document_number" disabled />
                </x-ui.field>

                <x-ui.field name="email" label="Email de tu cuenta">
                    <x-ui.input id="email" name="email" type="email" disabled />
                </x-ui.field>

                <x-ui.field name="first_name" label="Nombre" required>
                    <x-ui.input id="first_name" name="first_name" autocomplete="given-name" maxlength="100" />
                </x-ui.field>

                <x-ui.field name="last_name" label="Apellido" required>
                    <x-ui.input id="last_name" name="last_name" autocomplete="family-name" maxlength="100" />
                </x-ui.field>

                <x-ui.field name="cuil" label="CUIL" required hint="Con o sin guiones. Tiene que coincidir con tu DNI.">
                    <x-ui.input id="cuil" name="cuil" inputmode="numeric" maxlength="13" placeholder="20-12345678-6" />
                </x-ui.field>

                <x-ui.field name="birth_date" label="Fecha de nacimiento" required>
                    <x-ui.input id="birth_date" name="birth_date" type="date" autocomplete="bday" />
                </x-ui.field>

                <x-ui.field name="sex" label="Sexo" required>
                    <x-ui.select id="sex" name="sex">
                        <option value="">Seleccioná una opción</option>
                        @foreach ($sexes as $sex)
                            <option value="{{ $sex->value }}">{{ $sex->label() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="marital_status" label="Estado civil" required>
                    <x-ui.select id="marital_status" name="marital_status">
                        <option value="">Seleccioná una opción</option>
                        @foreach ($maritalStatuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="phone" label="Teléfono" required class="sm:col-span-2"
                            hint="Con código de área y sin 0 ni 15. Ejemplo: 2983 123456.">
                    <x-ui.input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" />
                </x-ui.field>
            </fieldset>

            <fieldset class="grid gap-4 sm:grid-cols-6" disabled data-form-body>
                <legend class="text-lg font-semibold text-slate-800 mb-2 sm:col-span-6">Dónde vivís</legend>

                <x-ui.field name="street" label="Calle" required class="sm:col-span-4">
                    <x-ui.input id="street" name="street" autocomplete="address-line1" maxlength="150" />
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
                    <x-ui.input id="postal_code" name="postal_code" autocomplete="postal-code" maxlength="10" />
                </x-ui.field>

                <x-ui.field name="city" label="Ciudad donde vivís" required class="sm:col-span-6">
                    <x-ui.input id="city" name="city" autocomplete="address-level2" maxlength="100" />
                </x-ui.field>
            </fieldset>

            {{--
                Hijos (solo Estudio, sin tope). Lo maneja resources/js/pages/paso-hijos.js:
                clona la plantilla por cada hijo y le pone nombres hijos.0.dni, hijos.1.dni, etc.
                `data-no-enviar` evita que estos campos viajen con los datos personales: los hijos
                se guardan aparte, en /api/inscription/children.
            --}}
            @if ($pideHijos)
                <fieldset class="space-y-4" disabled data-form-body data-no-enviar data-hijos
                          data-url-api="{{ route('api.children.show') }}">
                    <legend class="text-lg font-semibold text-slate-800 mb-2">Tus hijos</legend>
                    <p class="text-sm text-slate-600">Si tenés hijos, cargalos acá. Podés agregar todos los que tengas.</p>

                    <p data-sin-hijos class="text-sm text-slate-500">Todavía no cargaste hijos.</p>

                    <div data-lista-hijos class="space-y-4"></div>

                    <template data-plantilla-hijo>
                        <div data-fila-hijo class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
                            <p data-titulo-hijo class="font-medium text-slate-800 sm:col-span-2"></p>

                            <div>
                                <label data-etiqueta="dni" class="block text-sm font-medium text-slate-700 mb-1">DNI <span class="text-brand" aria-hidden="true">*</span></label>
                                <x-ui.input data-campo="dni" inputmode="numeric" maxlength="10" />
                                <p data-error hidden class="mt-1 text-xs text-red-600"></p>
                            </div>

                            <div>
                                <label data-etiqueta="fecha_nacimiento" class="block text-sm font-medium text-slate-700 mb-1">Fecha de nacimiento <span class="text-brand" aria-hidden="true">*</span></label>
                                <x-ui.input data-campo="fecha_nacimiento" type="date" />
                                <p data-error hidden class="mt-1 text-xs text-red-600"></p>
                            </div>

                            <div>
                                <label data-etiqueta="nombre" class="block text-sm font-medium text-slate-700 mb-1">Nombre <span class="text-brand" aria-hidden="true">*</span></label>
                                <x-ui.input data-campo="nombre" maxlength="100" />
                                <p data-error hidden class="mt-1 text-xs text-red-600"></p>
                            </div>

                            <div>
                                <label data-etiqueta="apellido" class="block text-sm font-medium text-slate-700 mb-1">Apellido <span class="text-brand" aria-hidden="true">*</span></label>
                                <x-ui.input data-campo="apellido" maxlength="100" />
                                <p data-error hidden class="mt-1 text-xs text-red-600"></p>
                            </div>

                            <div class="sm:col-span-2">
                                <button type="button" data-accion="quitar-hijo"
                                        class="text-sm text-slate-500 underline hover:text-red-600 cursor-pointer">Quitar este hijo</button>
                            </div>
                        </div>
                    </template>

                    <x-ui.button type="button" variant="outline" data-accion="agregar-hijo">Agregar hijo</x-ui.button>
                </fieldset>
            @endif

            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit" data-action="save">Guardar</x-ui.button>
                <x-ui.button type="button" variant="outline" data-action="save-and-exit">Guardar y salir</x-ui.button>
            </div>
        </form>
    </x-ui.section>

    @push('scripts')
        @vite('resources/js/pages/identity-step.js')
    @endpush
</x-app-layout>
