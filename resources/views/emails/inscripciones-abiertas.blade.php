<x-mail::message>
<h1>Ya están abiertas las inscripciones</h1>

<p>Hola{{ $nombre ? ', '.$nombre : '' }}. Desde ahora podés completar tu inscripción a {{ config('loteo.mails.nombre') }} en la web.</p>

<div class="mensaje">Tenés tiempo hasta el <strong>{{ $cierre }}</strong>.</div>

<x-mail::button :url="route('panel')">Ir a mi inscripción</x-mail::button>

Si ya la enviaste, no hace falta que la hagas de nuevo.
</x-mail::message>
