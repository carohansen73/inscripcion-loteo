<x-mail::message>
# {{ $titulo }}

Hola {{ $nombre }},

{{ $texto }}

<x-mail::panel>
**Beca:** {{ $beca }}

**Estado:** {{ $estado }}

**Número de inscripción:** {{ $referencia }}
</x-mail::panel>

@if ($observacion)
## Observación de la Oficina de Becas

{{ $observacion }}
@endif

<x-mail::button :url="$urlPanel">
Ver mi panel
</x-mail::button>

Saludos,<br>
{{ config('becas.mails.firma') }}
</x-mail::message>
