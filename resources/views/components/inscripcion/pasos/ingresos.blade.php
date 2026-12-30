{{-- Campos del paso, compartidos por el formulario del ciudadano y el del panel. En el panel se pasa `inscripcion` para precargarlos. --}}
@props(['inscripcion' => null])

@php($ingreso = $inscripcion?->ingresos->firstWhere('persona_id', $inscripcion->solicitante_id))

<fieldset class="grid gap-4 sm:grid-cols-2">
    <legend class="sr-only">Ingresos</legend>

    <x-ui.field name="tipo" label="Tipo de ingreso" required class="sm:col-span-2">
        <x-ui.select id="tipo" name="tipo">
            <option value="">Seleccioná una opción</option>
            @foreach (\App\Enums\TipoIngreso::cases() as $tipo)
                <option value="{{ $tipo->value }}" @selected(old('tipo', $ingreso?->tipo?->value) === $tipo->value)>{{ $tipo->etiqueta() }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.field>

    <x-ui.field name="monto_mensual" label="Ingreso mensual (en pesos)" required hint="Solo números.">
        <x-ui.input id="monto_mensual" name="monto_mensual" :value="old('monto_mensual', $ingreso?->monto_mensual)" inputmode="decimal" maxlength="14" />
    </x-ui.field>

    <x-ui.field name="antiguedad_meses" label="Antigüedad (en meses)" required>
        <x-ui.input id="antiguedad_meses" name="antiguedad_meses" :value="old('antiguedad_meses', $ingreso?->antiguedad_meses)" inputmode="numeric" maxlength="4" />
    </x-ui.field>
</fieldset>

<x-inscripcion.documentos :inscripcion="$inscripcion" :persona="$inscripcion?->solicitante" :documentos="['certificacion_ingresos' => 'Certificación de ingresos', 'planilla_testigos' => 'Planilla de testigos (solo trabajadores informales)']" />
