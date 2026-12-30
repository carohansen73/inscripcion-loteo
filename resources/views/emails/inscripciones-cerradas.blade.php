<x-mail::message>
<h1>Cerraron las inscripciones en la web</h1>

<p>Hola{{ $nombre ? ', '.$nombre : '' }}. Ya no se pueden enviar inscripciones a {{ config('loteo.mails.nombre') }} desde la web.</p>

Si enviaste la tuya, no tenés que hacer nada: te avisamos por este medio cuando haya novedades. Podés ver en qué estado está cuando quieras.

<x-mail::button :url="route('panel')">Ver mi inscripción</x-mail::button>
</x-mail::message>
