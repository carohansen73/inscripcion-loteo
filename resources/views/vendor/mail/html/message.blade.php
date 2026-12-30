{{-- Marco de todos los mails: cabecera y pie con los textos de config/loteo.php (mails). --}}
<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('loteo.mails.nombre') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
**{{ config('loteo.mails.firma') }}** · {{ config('loteo.mails.organismo') }}<br>
{{ implode(' · ', array_filter([config('loteo.datos_de_contacto.direccion'), config('loteo.datos_de_contacto.horario')])) }}<br>
{{ config('loteo.datos_de_contacto.whatsapp') ? 'WhatsApp '.config('loteo.datos_de_contacto.whatsapp').' · ' : '' }}[{{ config('loteo.mails.contacto') }}](mailto:{{ config('loteo.mails.contacto') }})
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>