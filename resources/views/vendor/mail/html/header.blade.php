{{--
    Cabecera de todos los mails: el logo oficial de la Municipalidad (public/img/footer-municipalidad.png) y el nombre de config/loteo.php (mails.nombre).
    Dónde tocar: el logo es un PNG de 864 px de ancho (se muestra a 240 para que se vea nítido en pantallas de alta densidad).
    Va como PNG porque Gmail y Outlook no muestran SVG, y con la URL completa porque el mail se abre fuera del sitio.
    El `?v=` (fecha del archivo) hace que Gmail y Cloudflare pidan la imagen de nuevo cuando se cambia: si no, siguen mostrando la anterior.
--}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('img/footer-municipalidad.png') }}?v={{ filemtime(public_path('img/footer-municipalidad.png')) }}" width="240" alt="Municipalidad de Tres Arroyos" style="display: block; margin: 0 auto 14px; border: 0; max-width: 100%; height: auto;">
{!! $slot !!}
</a>
</td>
</tr>
