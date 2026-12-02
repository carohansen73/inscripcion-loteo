{{--
    Cabecera de todos los mails: el logo oficial (Municipalidad + Honorable Concejo Deliberante, public/img/logo-mail.png) y el nombre de config/becas.php (mails.nombre).
    Dónde tocar: el logo es un PNG con fondo transparente de 560 px de ancho (se muestra a 280 para que se vea nítido en pantallas de alta densidad).
    Va como PNG porque Gmail y Outlook no muestran SVG, y con la URL completa porque el mail se abre fuera del sitio.
    El `?v=` (fecha del archivo) hace que Gmail y Cloudflare pidan la imagen de nuevo cuando se cambia: si no, siguen mostrando la anterior.
--}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('img/logo-mail.png') }}?v={{ filemtime(public_path('img/logo-mail.png')) }}" width="280" alt="Municipalidad de Tres Arroyos y Honorable Concejo Deliberante" style="display: block; margin: 0 auto 14px; border: 0; max-width: 100%; height: auto;">
{!! $slot !!}
</a>
</td>
</tr>
