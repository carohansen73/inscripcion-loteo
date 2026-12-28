<!-- ### 5. Planilla descargable en PDF (`resources/views/admin/inscripciones/pdf.blade.php`)
-->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Planilla de inscripción #{{ $inscripcion->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 14px; margin-top: 18px; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        td, th { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #f3f4f6; width: 32%; }
    </style>
</head>
<body>
    <h1>Planilla de inscripción #{{ $inscripcion->id }}</h1>
    <p>
        Convocatoria: <strong>{{ $inscripcion->convocatoria?->nombre ?? '—' }}</strong> |
        Estado: <strong>{{ $inscripcion->estado->etiqueta() }}</strong> |
        Canal: <strong>{{ strtoupper($inscripcion->canal?->value ?? '') }}</strong>
        @if ($inscripcion->numero_sorteo)
            | N.° de sorteo: <strong>{{ $inscripcion->numero_sorteo }}</strong>
        @endif
    </p>

    <h2>Datos del solicitante</h2>
    <table>
        <tr>
            <th>Apellido y nombre</th>
            <td>{{ $inscripcion->solicitante?->nombre_completo ?? '—' }}</td>
        </tr>
        <tr>
            <th>DNI / CUIL</th>
            <td>{{ $inscripcion->solicitante?->dni ?? '—' }} / {{ $inscripcion->solicitante?->cuil ?? '—' }}</td>
        </tr>
        <tr>
            <th>Teléfono / Email</th>
            <td>{{ $inscripcion->solicitante?->telefono ?? '—' }} / {{ $inscripcion->solicitante?->email ?? '—' }}</td>
        </tr>
        <tr>
            <th>Domicilio</th>
            <td>
                {{ trim(($inscripcion->solicitante?->calle ?? '').' '.($inscripcion->solicitante?->numero ?? '')) ?: '—' }}
                ({{ $inscripcion->solicitante?->localidad ?? '—' }})
            </td>
        </tr>
    </table>

    <h2>Documentación adjunta ({{ $inscripcion->documentos->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th>Archivo</th>
                <th>Tamaño</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($inscripcion->documentos as $documento)
                <tr>
                    <td>{{ $documento->nombre_original }}</td>
                    <td>{{ $documento->tamano_kb }} KB</td>
                    <td>{{ $documento->estado?->value ?? 'Pendiente' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">Sin documentos adjuntos.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($inscripcion->mensaje_oficina)
        <h2>Observaciones de oficina</h2>
        <p>{{ $inscripcion->mensaje_oficina }}</p>
    @endif
</body>
</html>
