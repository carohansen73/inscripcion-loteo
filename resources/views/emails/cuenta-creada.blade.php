<x-mail::message>
<h1>¡Te damos la bienvenida{{ $nombre ? ', '.$nombre : '' }}!</h1>

La oficina te creó una cuenta en el portal. Con ella podés seguir el estado de tu inscripción y ver los mensajes que te dejemos.

@if ($eligeClave)
Para empezar a usarla, elegí tu clave:

<x-mail::button :url="$url">Elegir mi clave</x-mail::button>

El enlace vence en {{ $minutos }} minutos. Si se te pasó, entrá al portal y pedí uno nuevo desde «Olvidé mi clave».
@else
Entrá con este email y la clave que te dieron en la oficina. Te recomendamos cambiarla desde tu perfil la primera vez que entres.

<x-mail::button :url="$url">Entrar al portal</x-mail::button>
@endif

Si no pediste esta cuenta, avisanos.
</x-mail::message>
