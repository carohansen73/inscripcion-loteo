<x-mail::message>
<h1>Hola{{ $nombre ? ', '.$nombre : '' }}</h1>

Recibimos un pedido para cambiar la clave de tu cuenta. Elegí una nueva desde acá:

<x-mail::button :url="$url">Elegir una clave nueva</x-mail::button>

El enlace vence en {{ $minutos }} minutos y se usa una sola vez.

Si no lo pediste, ignorá este mail: tu clave sigue siendo la misma. No le reenvíes este enlace a nadie.
</x-mail::message>
