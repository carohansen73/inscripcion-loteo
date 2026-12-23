{{--
    Paso Ingresos. Lo que se pide para acreditar los ingresos depende del tipo (pliego, punto 8.2):
    al elegir el tipo cambian la ayuda de la antigüedad, el texto de "Qué tenés que presentar" y el documento a subir
    (certificación de ingresos o planilla de testigos). Se maneja con Alpine (`tipo`).
    El ingreso mínimo en pesos se muestra solo si está cargado en config('loteo.ingreso_minimo') (pendiente del back).
--}}
@php
    $ingresoMinimo = config('loteo.ingreso_minimo');
@endphp

<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-slate-700">
            <div class="flex gap-3">
                <x-icons.informacion class="mt-0.5 size-5 shrink-0 text-brand" />
                <div class="space-y-2">
                    <p class="font-semibold text-slate-800">¿Cuánto tenés que ganar?</p>
                    <p>
                        Los ingresos tienen que alcanzar, como mínimo, el sueldo de un administrativo categoría 2 de la
                        Municipalidad (35 horas semanales){!! $ingresoMinimo ? ': hoy, <strong>$'.number_format($ingresoMinimo, 0, ',', '.').' por mes</strong>' : '' !!}.
                        La cuota del lote no puede superar el 35% de esos ingresos.
                    </p>
                    <ul class="list-disc space-y-1 pl-5">
                        <li>Tus ingresos cuentan completos (100%).</li>
                        <li>Los de los integrantes de tu grupo familiar cuentan a la mitad (50%).</li>
                    </ul>
                </div>
            </div>
        </div>

        <form novalidate class="mt-8 space-y-8" x-data="{ tipo: @js(old('tipo', '')) }">
            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-2 text-lg font-semibold text-slate-800 sm:col-span-2">Tus ingresos</legend>

                <x-ui.field name="tipo" label="Tipo de ingreso" required class="sm:col-span-2">
                    <x-ui.select id="tipo" name="tipo" x-model="tipo">
                        <option value="">Seleccioná una opción</option>
                        @foreach (\App\Enums\TipoIngreso::cases() as $tipo)
                            <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="monto_mensual" label="Ingreso mensual (en pesos)" required hint="Solo números, sin puntos ni signo $.">
                    <x-ui.input id="monto_mensual" name="monto_mensual" inputmode="decimal" maxlength="14" />
                </x-ui.field>

                <x-ui.field name="antiguedad_meses" label="Antigüedad (en meses)" required>
                    <x-ui.input id="antiguedad_meses" name="antiguedad_meses" inputmode="numeric" maxlength="4" aria-describedby="antiguedad-ayuda" />
                    <p id="antiguedad-ayuda" class="mt-1 text-xs text-slate-500">
                        <span x-show="tipo === '{{ \App\Enums\TipoIngreso::Dependencia->value }}'" x-cloak>En el mismo trabajo, sin cortes. Mínimo 2 años (24 meses).</span>
                        <span x-show="tipo === '{{ \App\Enums\TipoIngreso::MonotributoAutonomo->value }}'" x-cloak>Desde que te inscribiste como monotributista o autónomo. Mínimo 2 años (24 meses).</span>
                        <span x-show="tipo === '{{ \App\Enums\TipoIngreso::Informal->value }}'" x-cloak>Hace cuánto tenés este trabajo.</span>
                        <span x-show="tipo === ''">Por ejemplo, 2 años son 24 meses.</span>
                    </p>
                </x-ui.field>
            </fieldset>

            <section aria-labelledby="presentar-titulo" class="space-y-3">
                <h2 id="presentar-titulo" class="text-lg font-semibold text-slate-800">Qué tenés que presentar</h2>

                <p x-show="tipo === ''" class="rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-500">
                    Elegí el tipo de ingreso y acá te decimos qué documentación tenés que subir.
                </p>

                <div x-show="tipo === '{{ \App\Enums\TipoIngreso::Dependencia->value }}'" x-cloak class="space-y-3">
                    <p class="text-sm text-slate-600">
                        Los <strong>recibos de sueldo de los últimos 3 meses</strong>. Tienen que mostrar la antigüedad;
                        si no la muestran, sumá una constancia de tu empleador.
                    </p>
                </div>

                <div x-show="tipo === '{{ \App\Enums\TipoIngreso::MonotributoAutonomo->value }}'" x-cloak class="space-y-3">
                    <p class="text-sm text-slate-600">
                        Una <strong>certificación contable de ingresos</strong> de los últimos 3 meses, firmada por un contador.
                    </p>
                </div>

                <div x-show="['{{ \App\Enums\TipoIngreso::Dependencia->value }}', '{{ \App\Enums\TipoIngreso::MonotributoAutonomo->value }}'].includes(tipo)" x-cloak>
                    <x-inscripcion.documentos :titulo="false" :documentos="['certificacion_ingresos' => [
                        'nombre' => 'Certificación de ingresos',
                        'ayuda' => 'Si son varios archivos (por ejemplo, 3 recibos), juntalos en un solo PDF.',
                    ]]" />
                </div>

                <div x-show="tipo === '{{ \App\Enums\TipoIngreso::Informal->value }}'" x-cloak class="space-y-3">
                    <p class="text-sm text-slate-600">
                        La <strong>planilla de testigos</strong> completa y firmada: dos personas que den fe de tus ingresos.
                        No pueden ser parte de tu grupo familiar. Si uno de los testigos es tu empleador, alcanza con su declaración.
                    </p>
                    <x-inscripcion.documentos :titulo="false" :documentos="['planilla_testigos' => 'Planilla de testigos']" />
                </div>
            </section>

            <x-inscripcion.botones :paso="$paso" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
