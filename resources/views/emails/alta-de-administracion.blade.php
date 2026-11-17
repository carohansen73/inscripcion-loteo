<x-mail::message>
# Te registraron en el panel de Becas

Hola {{ $nombre }}, te registraron como **{{ $comoQuien }}** en el panel de {{ config('becas.mails.nombre') }} ({{ config('becas.mails.organismo') }}).

Para empezar, elegí tu clave con este botón. El enlace sirve durante **{{ $minutos }} minutos** y una sola vez.

<x-mail::button :url="$url">
Elegir mi clave
</x-mail::button>

Después entrás con este mismo email y la clave que elijas.

Si el enlace se vence o no te funciona, pedile a quien te registró que te lo mande de nuevo, o escribinos a {{ $contacto }}. Si no esperabas este mail, podés ignorarlo.

Saludos,<br>
{{ config('becas.mails.firma') }}
</x-mail::message>
