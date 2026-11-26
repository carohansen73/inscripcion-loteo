{{--
    Ícono de la pestaña del navegador. Va dentro del <head> de cada layout: <x-favicon />.
    Dónde tocar: el dibujo es public/logo.svg (el mismo del logo del sitio).
    Safari y los celulares viejos no leen SVG: para ellos, generar `favicon.ico` y `apple-touch-icon.png` a partir de
    logo.svg (con un generador de favicons), dejarlos en public/ y descomentar las dos líneas de abajo.
--}}
<link rel="icon" href="{{ asset('logo.svg') }}" type="image/svg+xml">
{{-- <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32"> --}}
{{-- <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}"> --}}
