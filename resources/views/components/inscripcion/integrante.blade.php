{{--
    Tarjeta de un integrante del grupo familiar. Se usa como plantilla: resources/js/pages/grupo-familiar.js
    la copia por cada integrante y cambia "__i__" por su número (así los nombres quedan integrantes[0][dni], etc.).
--}}
@props(['indice' => '__i__', 'integrante' => null, 'inscripcion' => null])

@php
    $base = "integrantes[{$indice}]";
    $persona = $integrante?->persona;
    $ingreso = $persona ? $inscripcion?->ingresos->firstWhere('persona_id', $persona->id) : null;
    $anterior = fn (string $campo, $valor) => old("integrantes.{$indice}.{$campo}", $valor);
    $aporta = session()->hasOldInput() ? (bool) $anterior('aporta_ingresos', false) : (bool) $integrante?->aporta_ingresos;
@endphp

<details @if (! $integrante || $errors->has("integrantes.{$indice}.*")) open @endif data-integrante class="group rounded-xl border border-slate-200 bg-white">
    <summary class="flex items-center justify-between gap-3 p-4">
        <span>
            <span data-titulo class="font-semibold text-slate-800"></span>
            <span data-resumen class="ms-2 text-sm text-slate-500"></span>
        </span>
        <span class="text-sm font-medium text-brand group-open:hidden">Abrir</span>
        <span class="hidden text-sm font-medium text-brand group-open:inline">Plegar</span>
    </summary>

    <div class="space-y-8 border-t border-slate-100 p-4">
        @if ($integrante)
            <input type="hidden" name="{{ $base }}[id]" value="{{ $integrante->id }}">
        @endif

        <x-ui.field :name="$base.'[vinculo]'" :label="$inscripcion ? 'Vínculo con el solicitante' : 'Vínculo con vos'" required>
            <x-ui.select :id="$base.'[vinculo]'" :name="$base.'[vinculo]'" data-vinculo>
                <option value="">Seleccioná una opción</option>
                @foreach (\App\Enums\Vinculo::cases() as $vinculo)
                    <option value="{{ $vinculo->value }}" @selected($anterior('vinculo', $integrante?->vinculo?->value) === $vinculo->value)>{{ $vinculo->etiqueta() }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>

        <x-inscripcion.persona :prefijo="$base.'['" sufijo="]" :domicilio="false" :persona="$persona" />

        <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf"
            :inscripcion="$inscripcion" :persona="$persona"
            :documentos="[$base.'[dni_frente]' => ['nombre' => 'DNI (frente)', 'tipo' => 'dni_frente'], $base.'[dni_dorso]' => ['nombre' => 'DNI (dorso)', 'tipo' => 'dni_dorso']]" />

        <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
            <input type="checkbox" name="{{ $base }}[aporta_ingresos]" value="1" @checked($aporta) data-tiene-ingresos class="rounded border-slate-300 text-brand">
            Tiene ingresos
        </label>

        <fieldset data-ingresos @unless ($aporta) hidden disabled @endunless class="space-y-4">
            <legend class="sr-only">Ingresos del integrante</legend>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field :name="$base.'[tipo]'" label="Tipo de ingreso" required class="sm:col-span-2">
                    <x-ui.select :id="$base.'[tipo]'" :name="$base.'[tipo]'">
                        <option value="">Seleccioná una opción</option>
                        @foreach (\App\Enums\TipoIngreso::cases() as $tipo)
                            <option value="{{ $tipo->value }}" @selected($anterior('tipo', $ingreso?->tipo?->value) === $tipo->value)>{{ $tipo->etiqueta() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field :name="$base.'[monto_mensual]'" label="Ingreso mensual (en pesos)" required hint="Solo números.">
                    <x-ui.input :id="$base.'[monto_mensual]'" :name="$base.'[monto_mensual]'" :value="$anterior('monto_mensual', $ingreso?->monto_mensual)" inputmode="decimal" maxlength="14" />
                </x-ui.field>

                <x-ui.field :name="$base.'[antiguedad_meses]'" label="Antigüedad (en meses)" required>
                    <x-ui.input :id="$base.'[antiguedad_meses]'" :name="$base.'[antiguedad_meses]'" :value="$anterior('antiguedad_meses', $ingreso?->antiguedad_meses)" inputmode="numeric" maxlength="4" />
                </x-ui.field>
            </div>

            <x-inscripcion.documentos :inscripcion="$inscripcion" :persona="$persona" :documentos="[
                $base.'[certificacion_ingresos]' => ['nombre' => 'Certificación de ingresos', 'tipo' => 'certificacion_ingresos'],
                $base.'[planilla_testigos]' => ['nombre' => 'Planilla de testigos (solo trabajadores informales)', 'tipo' => 'planilla_testigos'],
            ]" />
        </fieldset>

        <button type="button" data-quitar class="text-sm text-slate-500 underline hover:text-red-600">Quitar este integrante</button>
    </div>
</details>
