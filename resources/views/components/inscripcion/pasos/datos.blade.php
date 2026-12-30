{{-- Campos del paso, compartidos por el formulario del ciudadano y el del panel. En el panel se pasa `inscripcion` para precargarlos. --}}
@props(['inscripcion' => null])

<x-inscripcion.persona :persona="$inscripcion?->solicitante" />
{{-- La residencia (pliego, punto 3.2) se pide solo si el DNI no alcanza: dos comprobantes distintos. --}}
<x-inscripcion.documentos :inscripcion="$inscripcion" :persona="$inscripcion?->solicitante" formatos=".jpg,.jpeg,.png,.pdf" :documentos="[
    'dni_frente' => 'DNI (frente)',
    'dni_dorso' => 'DNI (dorso)',
    'residencia' => [
        'nombre' => 'Constancia de residencia (solo si tu DNI no la acredita)',
        'ayuda' => 'Subí dos comprobantes distintos que muestren tu domicilio: licencia de conducir, contrato de alquiler, resumen de tarjeta, teléfono, luz, gas, cable o internet.',
        'cantidad' => 2,
    ],
]" />
