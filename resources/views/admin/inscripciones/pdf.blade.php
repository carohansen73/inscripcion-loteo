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

    @php
        $filas = fn ($persona, $domicilio = true) => [
            'Apellido y nombre' => trim($persona?->apellido.' '.$persona?->nombre),
            'DNI / CUIL' => ($persona?->dni ?: '—').' / '.($persona?->cuil ?: '—'),
            'Fecha de nacimiento' => $persona?->fecha_nacimiento?->format('d/m/Y'),
            'Nacionalidad' => $persona?->nacionalidad,
            'Estado civil' => \App\Enums\EstadoCivil::tryFrom((string) $persona?->estado_civil)?->etiqueta() ?? $persona?->estado_civil,
            'Teléfono / Email' => ($persona?->telefono ?: '—').' / '.($persona?->email ?: '—'),
        ] + ($domicilio ? [
            'Domicilio' => trim($persona?->calle.' '.$persona?->numero),
            'Piso / Depto.' => trim($persona?->piso.' '.$persona?->departamento),
            'Localidad' => $persona?->localidad,
        ] : []);

        $ingreso = function ($personaId) use ($inscripcion) {
            $ingreso = $inscripcion->ingresos->firstWhere('persona_id', $personaId);

            return $ingreso
                ? $ingreso->tipo->etiqueta().' — $ '.number_format((float) $ingreso->monto_mensual, 2, ',', '.').' por mes'
                    .($ingreso->antiguedad_meses !== null ? " — {$ingreso->antiguedad_meses} meses de antigüedad" : '')
                : null;
        };

        $secciones = ['Datos del solicitante' => $filas($inscripcion->solicitante) + ['Ingresos' => $ingreso($inscripcion->solicitante_id)]];

        foreach ($inscripcion->integrantes as $i => $integrante) {
            $secciones['Grupo familiar: integrante '.($i + 1)] = ['Vínculo' => $integrante->vinculo->etiqueta()]
                + $filas($integrante->persona, false)
                + ['Ingresos' => $integrante->aporta_ingresos ? $ingreso($integrante->persona_id) : 'No aporta'];
        }

        if ($inscripcion->garante) {
            $secciones['Fiador'] = $filas($inscripcion->garante);
        }
    @endphp

    @foreach ($secciones as $titulo => $datos)
        <h2>{{ $titulo }}</h2>
        <table>
            @foreach ($datos as $etiqueta => $dato)
                <tr>
                    <th>{{ $etiqueta }}</th>
                    <td>{{ filled($dato) ? $dato : '—' }}</td>
                </tr>
            @endforeach
        </table>
    @endforeach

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
            <td>{{ $documento->tipo?->nombre ?? 'Documento' }} ({{ $documento->persona?->nombre_completo ?? '—' }})<br>{{ $documento->nombre_original }}</td>
            <td>{{ $documento->tamano_kb }} KB</td>
            <td>Adjunto en sistema</td>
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
