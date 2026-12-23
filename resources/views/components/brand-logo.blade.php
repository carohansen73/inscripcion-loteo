{{--
    Logo del sitio (el 3A de la Municipalidad en blanco sobre un cuadrado con degradé azul → celeste + "Mi Lote · Tres Arroyos"). Se usa en el menú, el pie, las pantallas de error y el ingreso.
    Dónde tocar:
      - El dibujo (el 3A y el degradé): public/logo.svg. Es el mismo archivo que se sube al generador de favicons.
      - El nombre: acá.
    `oscuro` = true cuando va sobre fondo oscuro (el pie): el texto sale blanco; si no, gris oscuro.
    `textoEnCelular` = false cuando no hay lugar (el menú público, con dos botones al lado): en pantallas chicas queda solo
    el cuadrado del logo y el nombre sigue ahí para los lectores de pantalla.
--}}
@props(['oscuro' => false, 'textoEnCelular' => true])

<span {{ $attributes->class(['flex items-center gap-2 text-sm font-bold', $oscuro ? 'text-white' : 'text-gray-800']) }}>
    <img src="{{ asset('logo.svg') }}" alt="" class="h-7 w-7" width="28" height="28">
    <span @class(['max-sm:sr-only' => ! $textoEnCelular])>Mi Lote · Tres Arroyos</span>
</span>
