{{-- Todos los datos de una persona, solo para ver. `domicilio` en false para los integrantes (viven con el solicitante). --}}
@props(['persona', 'domicilio' => true])

@php
    $datos = [
        'Apellido y nombre' => trim($persona->apellido.' '.$persona->nombre),
        'DNI' => $persona->dni,
        'CUIL' => $persona->cuil,
        'Fecha de nacimiento' => $persona->fecha_nacimiento ? $persona->fecha_nacimiento->format('d/m/Y').' ('.$persona->edad().' años)' : null,
        'Nacionalidad' => $persona->nacionalidad,
        'Estado civil' => \App\Enums\EstadoCivil::tryFrom((string) $persona->estado_civil)?->etiqueta() ?? $persona->estado_civil,
        'Teléfono' => $persona->telefono,
        'Email de contacto' => $persona->email,
    ];

    if ($domicilio) {
        $datos += [
            'Calle y número' => trim($persona->calle.' '.$persona->numero),
            'Piso / Depto.' => implode(' / ', array_filter([$persona->piso, $persona->departamento], 'filled')),
            'Localidad' => $persona->localidad,
        ];
    }
@endphp

<dl {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3']) }}>
    @foreach ($datos as $etiqueta => $dato)
        <div class="min-w-0">
            <dt class="text-gray-500">{{ $etiqueta }}</dt>
            <dd class="mt-0.5 break-words font-medium text-gray-900">{{ filled($dato) ? $dato : '—' }}</dd>
        </div>
    @endforeach
</dl>
