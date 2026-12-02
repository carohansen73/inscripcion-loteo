{{--
    Cabecera de todos los mails: el logo del sitio (public/img/logo-mail.png) y el nombre de config/becas.php (mails.nombre).
    Dónde tocar: el dibujo se genera desde public/logo.svg (si cambia, volver a exportar logo-mail.png a 192 x 192 con fondo transparente).
    El logo va como PNG porque Gmail y Outlook no muestran SVG, y con la URL completa porque el mail se abre fuera del sitio.
--}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('img/logo-mail.png') }}" width="48" height="48" alt="" style="display: block; margin: 0 auto 8px; border: 0;">
{!! $slot !!}
</a>
</td>
</tr>
