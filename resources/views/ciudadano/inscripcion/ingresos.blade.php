<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <form novalidate class="mt-8 space-y-8">
            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="sr-only">Ingresos</legend>

                <x-ui.field name="tipo" label="Tipo de ingreso" required class="sm:col-span-2">
                    <x-ui.select id="tipo" name="tipo">
                        <option value="">Seleccioná una opción</option>
                        @foreach (\App\Enums\TipoIngreso::cases() as $tipo)
                            <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="monto_mensual" label="Ingreso mensual (en pesos)" required hint="Solo números.">
                    <x-ui.input id="monto_mensual" name="monto_mensual" inputmode="decimal" maxlength="14" />
                </x-ui.field>

                <x-ui.field name="antiguedad_meses" label="Antigüedad (en meses)" required>
                    <x-ui.input id="antiguedad_meses" name="antiguedad_meses" inputmode="numeric" maxlength="4" />
                </x-ui.field>
            </fieldset>

            <x-inscripcion.documentos :documentos="['certificacion_ingresos' => 'Certificación de ingresos', 'planilla_testigos' => 'Planilla de testigos (solo trabajadores informales)']" />
            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
