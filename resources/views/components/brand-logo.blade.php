{{--
    Logo del sitio (estrella con degradé + "BecasTresArroyos"). Se usa en el menú, el pie, las pantallas de error y el ingreso.
    Dónde tocar: el nombre y el dibujo, acá (se cambian en todos lados a la vez).
    `oscuro` = true cuando va sobre fondo oscuro (el pie): el texto sale blanco; si no, gris oscuro.
--}}
@props(['oscuro' => false])

<span {{ $attributes->class(['flex items-center gap-2 text-sm font-bold', $oscuro ? 'text-white' : 'text-gray-800']) }}>
    <span class="flex h-7 w-7 items-center justify-center rounded-lg" style="background: linear-gradient(135deg, #ec4899, #a855f7);">
        <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292Z"/>
        </svg>
    </span>
    BecasTresArroyos
</span>
