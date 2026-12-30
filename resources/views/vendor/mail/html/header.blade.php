{{--
    Cabecera de todos los mails: el ícono del sitio (el mismo de la pestaña del navegador) y los nombres de config/loteo.php (mails).
    Va como PNG porque Gmail y Outlook no muestran SVG, y con la URL completa porque el mail se abre fuera del sitio.
    El `?v=` (fecha del archivo) hace que Gmail y Cloudflare pidan la imagen de nuevo cuando se cambia: si no, siguen mostrando la anterior.
--}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('web-app-manifest-192x192.png') }}?v={{ filemtime(public_path('web-app-manifest-192x192.png')) }}" width="64" height="64" alt="" style="display: block; margin: 0 auto 12px; border: 0;">
{!! $slot !!}
<span class="organismo">{{ config('loteo.mails.organismo') }}</span>
</a>
</td>
</tr>
