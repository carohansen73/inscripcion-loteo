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

@if ($urlCuenta)
<x-mail::button :url="$urlCuenta">
Cargar mi cuenta de cobro
</x-mail::button>

Si preferís, también podés entrar a [tu panel]({{ $urlPanel }}): ahí te sale un aviso para cargarla.
@else
<x-mail::button :url="$urlPanel">
Ver mi panel
</x-mail::button>
@endif

Saludos,<br>
{{ config('becas.mails.firma') }}
</x-mail::message>
