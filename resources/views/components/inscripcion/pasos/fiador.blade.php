{{-- Campos del paso, compartidos por el formulario del ciudadano y el del panel. En el panel se pasa `inscripcion` para precargarlos. --}}
@props(['inscripcion' => null])

<x-inscripcion.persona prefijo="fiador_" :persona="$inscripcion?->garante" />
<x-inscripcion.documentos :inscripcion="$inscripcion" :persona="$inscripcion?->garante" formatos=".jpg,.jpeg,.png,.pdf"
    :documentos="[
        'fiador_dni_frente' => ['nombre' => 'DNI (frente)', 'tipo' => 'dni_frente'],
        'fiador_dni_dorso' => ['nombre' => 'DNI (dorso)', 'tipo' => 'dni_dorso'],
        'fiador_ingresos' => ['nombre' => 'Comprobante de ingresos (PDF)', 'tipo' => 'certificacion_ingresos'],
    ]" />
