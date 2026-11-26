{{--
    Tarjeta de una beca o trámite. Tonos: brand, accent, neutral.
    `ilustracion` = componente con el SVG (lo elige HomeCard::ilustracion según la beca y el estado).
    Si se le pasa `onclick`, la tarjeta se comporta como botón
    (accesible con teclado).
    Opcionales: `actionLabel` con `actionUrl` (botón; sin URL queda deshabilitado),
    `actionMethod` (`post` envía un formulario), `note` (aviso debajo del botón) y
    `withdrawUrl` (ofrece "Darme de baja", con confirmación) y `observation` (observacion de los admins: si el botón lleva al formulario, se corta en
    `becas.observacion_en_tarjeta` caracteres con "Ver completa en el formulario"; si no, se muestra entera).
    `aspecto` = colores y textos por pieza según el estado (borde, boton, header, icono, titulo, detalle): vienen de
    config/becas.php → `aspecto_por_estado` (ver ScholarshipStatus::aspecto). Sin `titulo` no se dibuja el
    encabezado, y sin `borde` el borde usa el tono (`tone`).
    Para cambiar otra pieza, usar `$aspecto['clave']` en esta vista y agregar la clave en la config.
--}}
@props([
    'tone' => 'brand',
    'ilustracion' => null,
    'tag',
    'title',
    'description',
    'period' => null,
    'actionLabel' => null,
    'actionUrl' => null,
    'note' => null,
    'actionMethod' => 'get',
    'withdrawUrl' => null,
    'observation' => null,
    'aspecto' => [],
])

@php
    $tones = [
        'brand' => ['border' => 'border-indigo-300'],
        'accent' => ['border' => 'border-pink-300'],
        'neutral' => ['border' => 'border-gray-300'],
    ];
    $style = $tones[$tone] ?? $tones['brand'];
    $interactive = $attributes->has('onclick');
    // Colores del botón según el estado (config/becas.php → aspecto_por_estado → boton). Sin ellos, el botón de siempre.
    $colorBoton = $aspecto['boton'] ?? '';
@endphp

<div {{ $attributes
    ->merge($interactive ? ['role' => 'button', 'tabindex' => 0, 'onkeydown' => "if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }"] : [])
    ->class([
        'relative overflow-hidden rounded-2xl p-6 flex flex-col justify-between min-h-52 bg-slate-50 border-l-4 ring-1 hover:shadow-lg',
        $aspecto['borde'] ?? $style['border'],
        'cursor-pointer' => $interactive,
    ]) }}>
    <div class="relative z-10">
        @isset($aspecto['titulo'])
            {{-- Encabezado con el estado: ocupa todo el ancho de la tarjeta (los márgenes negativos compensan su relleno). --}}
            <div class="-mx-6 -mt-6 mb-4 flex items-center gap-3 border-b border-black/5 px-6 py-4 {{ $aspecto['header'] ?? '' }}">
                @isset($aspecto['icono'])
                    @if (! empty($aspecto['icono_caja']))
                        {{-- Con `icono_caja`: círculo de 36 px con esos colores y el ícono chico adentro. --}}
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $aspecto['icono_caja'] }}">
                            <x-dynamic-component :component="'icons.'.$aspecto['icono']" class="h-5 w-5" />
                        </span>
                    @else
                        <x-dynamic-component :component="'icons.'.$aspecto['icono']" class="h-9 w-9 shrink-0" />
                    @endif
                @endisset

                <div>
                    <p class="font-semibold leading-tight">{{ $aspecto['titulo'] }}</p>
                    @isset($aspecto['detalle'])
                        <p class="mt-0.5 text-xs leading-snug opacity-80">{{ $aspecto['detalle'] }}</p>
                    @endisset
                </div>
            </div>
        @endisset

        @if ($ilustracion)
            {{-- El SVG se recorta para llenar el cuadro (como object-cover). --}}
            <div class="overflow-hidden rounded-xl">
                <x-dynamic-component :component="$ilustracion" class="block h-48 w-full {{ $aspecto['ilustracion'] ?? '' }}" />
            </div>
        @endif

        <div class="mb-2 mt-4 flex flex-wrap gap-2">
            {{-- La etiqueta del tipo de beca es siempre del mismo color (no depende del tono de la beca). --}}
            <x-ui.badge tone="brand">{{ $tag }}</x-ui.badge>
        </div>

        <h3 class="text-xl font-semibold text-slate-800 mb-1">{{ $title }}</h3>
        <p class="text-sm text-slate-600 mb-4">{{ $description }}</p>

        @if ($period)
            <p class="text-xs text-slate-500">Período de inscripción</p>
            <p class="text-sm font-medium text-slate-800 mb-4">{{ $period }}</p>
        @endif

        @if ($observation)
            @php
                // Si el botón lleva al formulario (ahí se lee completa), la tarjeta muestra solo el principio.
                // Sin formulario adonde ir (ej. rechazada), se muestra entera: no hay otro lugar donde leerla.
                $limite = (int) config('becas.observacion_en_tarjeta');
                $sePuedeCortar = $actionUrl && $actionMethod === 'get' && mb_strlen($observation) > $limite;
            @endphp
            <div class="mb-4 rounded-xl border p-3 text-sm text-slate-700 {{ $aspecto['observacion'] ?? 'border-slate-200 bg-white' }}">
                <p class="text-xs font-semibold {{ $aspecto['observacion_titulo'] ?? 'text-slate-500' }}">Observación de la Oficina de Becas</p>
                <p class="mt-1 whitespace-pre-line">{{ $sePuedeCortar ? \Illuminate\Support\Str::limit($observation, $limite) : $observation }}</p>
                @if ($sePuedeCortar)
                    <a href="{{ $actionUrl }}" class="mt-1 inline-block text-xs font-medium text-brand-strong underline">Ver completa en el formulario</a>
                @endif
            </div>
        @endif

        @if ($actionLabel)
            @if ($actionUrl && $actionMethod === 'post')
                <form method="POST" action="{{ $actionUrl }}">
                    @csrf
                    <x-ui.button type="submit" shine :variant="$colorBoton ? 'libre' : 'primary'" :class="$colorBoton">{{ $actionLabel }}</x-ui.button>
                </form>
            @elseif ($actionUrl)
                <x-ui.button :href="$actionUrl" shine :variant="$colorBoton ? 'libre' : 'primary'" :class="$colorBoton">{{ $actionLabel }}</x-ui.button>
            @else
                <x-ui.button disabled :variant="$colorBoton ? 'libre' : 'primary'" :class="trim($colorBoton.' opacity-50 cursor-not-allowed!')">{{ $actionLabel }}</x-ui.button>
            @endif

            @if ($note)
                <p class="mt-2 text-xs text-slate-500">{{ $note }}</p>
            @endif

            @if ($withdrawUrl)
                <form method="POST" action="{{ $withdrawUrl }}" class="mt-3"
                      onsubmit="return confirm('¿Seguro que querés darte de baja de esta beca? Si es la única que pediste, se borran todos tus datos y archivos y vas a tener que volver a cargarlos si te inscribís de nuevo.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs text-slate-500 underline hover:text-red-600 cursor-pointer">Darme de baja</button>
                </form>
            @endif
        @endif
    </div>
</div>
