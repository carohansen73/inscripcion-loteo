{{--
    Ícono de la pestaña del navegador y del acceso directo en el celular. Va dentro del <head> de cada layout: <x-favicon />.
    Dónde tocar: los archivos están en public/ y los generó realfavicongenerator.net a partir de logo.svg:
    favicon.svg (navegadores nuevos), favicon-96x96.png y favicon.ico (el resto), apple-touch-icon.png (iPhone),
    site.webmanifest con web-app-manifest-*.png (Android). Para cambiar el dibujo: volver a generarlos y pisar esos archivos.
--}}
<link rel="icon" type="image/png" href="{{ asset('favicon-96x96.png') }}" sizes="96x96">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
