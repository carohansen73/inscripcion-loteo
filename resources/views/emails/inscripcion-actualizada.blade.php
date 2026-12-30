{{-- Lo que escribe la oficina va dentro de un <div>: así el Markdown no lo interpreta y se respetan los renglones. --}}
@php
    [$fondo, $color] = match ($estado) {
        \App\Enums\EstadoInscripcion::Aceptada => ['#dcfce7', '#166534'],
        \App\Enums\EstadoInscripcion::Rechazada => ['#fee2e2', '#991b1b'],
        \App\Enums\EstadoInscripcion::Incompleta => ['#fef3c7', '#92400e'],
        default => ['#dbeafe', '#1e40af'],
    };
@endphp
<x-mail::message>
<h1>{{ $titulo }}</h1>

<p>Hola{{ $nombre ? ', '.$nombre : '' }}. {{ $texto }}</p>

<p>Estado: <span style="background-color: {{ $fondo }}; color: {{ $color }}; border-radius: 12px; padding: 4px 12px; font-size: 14px; font-weight: bold;">{{ $estado->etiqueta() }}</span></p>

@if (filled($mensaje))
<div class="mensaje"><strong>Mensaje de la oficina</strong><br>
{!! nl2br(e(trim($mensaje))) !!}</div>

@endif
@if ($tieneCuenta)
<x-mail::button :url="route('panel')">Ver mi inscripción</x-mail::button>
@else
Como te inscribiste en la oficina, cualquier trámite o consulta la hacés ahí, con tu DNI.
@endif
</x-mail::message>
