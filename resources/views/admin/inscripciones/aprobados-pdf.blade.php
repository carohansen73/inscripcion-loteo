{{-- Listado para publicar. Solo los datos del punto 9 del pliego: no agregar otras columnas. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de solicitantes aprobados</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 17px; margin: 0 0 4px; }
        p { margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        td, th { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #f3f4f6; }
    </style>
</head>
<body>
    <h1>Listado de solicitantes aprobados</h1>
    <p>{{ $convocatoria->nombre }} · {{ config('loteo.mails.organismo') }}</p>
    <p>Total: {{ $inscripciones->count() }} · Fecha: {{ now()->format('d/m/Y') }}</p>

    <table>
        <thead>
            <tr><th>N.° de inscripción</th><th>Apellido</th><th>Nombre</th><th>DNI</th></tr>
        </thead>
        <tbody>
            @foreach ($inscripciones as $inscripcion)
                <tr>
                    <td>{{ $inscripcion->id }}</td>
                    <td>{{ $inscripcion->solicitante?->apellido }}</td>
                    <td>{{ $inscripcion->solicitante?->nombre }}</td>
                    <td>{{ $inscripcion->solicitante?->dni }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
