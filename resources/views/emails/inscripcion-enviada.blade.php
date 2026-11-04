<x-mail::message>
# ¡Recibimos tu inscripción!

Hola {{ $nombre }}, ya tenemos tu inscripción.

<x-mail::panel>
**Número de inscripción:** {{ $referencia }}

**Enviada el:** {{ $fecha }}

**Becas pedidas:** {{ implode(', ', $becas) }}
</x-mail::panel>

## ¿Qué sigue?

Vamos a revisar tu inscripción y tus documentos. Cuando haya novedades te avisamos por mail, y también podés ver el estado en tu panel.

Hasta que la revisemos no vas a poder modificarla.

<x-mail::button :url="$urlPanel">
Ver mi panel
</x-mail::button>

Saludos,<br>
{{ config('becas.mails.firma') }}
</x-mail::message>
