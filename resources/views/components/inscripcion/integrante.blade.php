{{--
    Tarjeta de un integrante del grupo familiar. Se usa como plantilla: resources/js/pages/grupo-familiar.js
    la copia por cada integrante y cambia "__i__" por su número (así los nombres quedan integrantes[0][dni], etc.).
--}}
@php($base = 'integrantes[__i__]')

<details open data-integrante class="group rounded-xl border border-slate-200 bg-white">
    <summary class="flex items-center justify-between gap-3 p-4">
        <span>
            <span data-titulo class="font-semibold text-slate-800"></span>
            <span data-resumen class="ms-2 text-sm text-slate-500"></span>
        </span>
        <span class="text-sm font-medium text-brand group-open:hidden">Abrir</span>
        <span class="hidden text-sm font-medium text-brand group-open:inline">Plegar</span>
    </summary>

    <div class="space-y-8 border-t border-slate-100 p-4">
        <x-ui.field :name="$base.'[vinculo]'" label="Vínculo con vos" required>
            <x-ui.select :id="$base.'[vinculo]'" :name="$base.'[vinculo]'" data-vinculo>
                <option value="">Seleccioná una opción</option>
                @foreach (\App\Enums\Vinculo::cases() as $vinculo)
                    <option value="{{ $vinculo->value }}">{{ $vinculo->etiqueta() }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>

        <x-inscripcion.persona :prefijo="$base.'['" sufijo="]" :domicilio="false" />

        <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf"
            :documentos="[$base.'[dni_frente]' => 'DNI (frente)', $base.'[dni_dorso]' => 'DNI (dorso)']" />

        <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
            <input type="checkbox" name="{{ $base }}[aporta_ingresos]" value="1" data-tiene-ingresos class="rounded border-slate-300 text-brand">
            Tiene ingresos
        </label>

        <fieldset data-ingresos hidden disabled class="space-y-4">
            <legend class="sr-only">Ingresos del integrante</legend>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field :name="$base.'[tipo]'" label="Tipo de ingreso" required class="sm:col-span-2">
                    <x-ui.select :id="$base.'[tipo]'" :name="$base.'[tipo]'">
                        <option value="">Seleccioná una opción</option>
                        @foreach (\App\Enums\TipoIngreso::cases() as $tipo)
                            <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field :name="$base.'[monto_mensual]'" label="Ingreso mensual (en pesos)" required hint="Solo números.">
                    <x-ui.input :id="$base.'[monto_mensual]'" :name="$base.'[monto_mensual]'" inputmode="decimal" maxlength="14" />
                </x-ui.field>

                <x-ui.field :name="$base.'[antiguedad_meses]'" label="Antigüedad (en meses)" required>
                    <x-ui.input :id="$base.'[antiguedad_meses]'" :name="$base.'[antiguedad_meses]'" inputmode="numeric" maxlength="4" />
                </x-ui.field>
            </div>

            <x-inscripcion.documentos :documentos="[$base.'[certificacion_ingresos]' => 'Certificación de ingresos', $base.'[planilla_testigos]' => 'Planilla de testigos (solo trabajadores informales)']" />
        </fieldset>

        <button type="button" data-quitar class="text-sm text-slate-500 underline hover:text-red-600">Quitar este integrante</button>
    </div>
</details>
