{{--
    Logo del sitio (estrella con degradé + "BecasTresArroyos"). Se usa en el menú, el pie, las pantallas de error y el ingreso.
    Dónde tocar:
      - El dibujo (la estrella y el degradé): public/logo.svg. Es el mismo archivo que se sube al generador de favicons.
      - El nombre: acá.
    `oscuro` = true cuando va sobre fondo oscuro (el pie): el texto sale blanco; si no, gris oscuro.
--}}
@props(['oscuro' => false])

<span {{ $attributes->class(['flex items-center gap-2 text-sm font-bold', $oscuro ? 'text-white' : 'text-gray-800']) }}>
    <img src="{{ asset('logo.svg') }}" alt="" class="h-7 w-7" width="28" height="28">
    BecasTresArroyos
</span>
