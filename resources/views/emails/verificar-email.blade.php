<x-mail::message>
@if ($bienvenida)
<h1>¡Te damos la bienvenida{{ $nombre ? ', '.$nombre : '' }}!</h1>

Creaste tu cuenta en el portal de {{ config('loteo.mails.nombre') }}. Falta un solo paso para usarla: confirmar que este email es tuyo.
@else
<h1>Hola{{ $nombre ? ', '.$nombre : '' }}</h1>

Confirmá que este email es tuyo para seguir usando tu cuenta.
@endif

<x-mail::button :url="$url">Confirmar mi email</x-mail::button>

El enlace vence en {{ $minutos }} minutos. Si se te pasó, entrá al portal y pedí uno nuevo.

Si no creaste esta cuenta, ignorá este mail.
</x-mail::message>
