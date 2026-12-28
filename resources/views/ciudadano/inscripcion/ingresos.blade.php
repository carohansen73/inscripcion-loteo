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

        <form novalidate class="space-y-8">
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
