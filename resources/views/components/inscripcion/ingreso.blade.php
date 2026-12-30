{{--
    Un ingreso (un trabajo o actividad). Se usa como plantilla: el JavaScript la copia por cada ingreso
    y cambia "__j__" por su número. `base` es el comienzo del name, ej. "integrantes[0][ingresos][__j__]".
--}}
@props(['base'])

<div data-ingreso class="space-y-4 rounded-lg border border-slate-200 p-4">
    <div class="flex items-center justify-between gap-3">
        <p data-titulo-ingreso class="font-semibold text-slate-800"></p>
        <button type="button" data-quitar-ingreso class="text-sm text-slate-500 underline hover:text-red-600">Quitar ingreso</button>
    </div>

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
</div>
