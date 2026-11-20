{{--
    Tarjeta de una beca o trámite. Tonos: brand, accent, neutral.
    El ícono decorativo va en el slot `icon`. Si se le pasa `onclick`, la tarjeta se comporta como botón
    (accesible con teclado).
    Opcionales: `status` (etiqueta de estado, con `statusTone`), `actionLabel` con `actionUrl` (botón; sin URL
    queda deshabilitado), `actionMethod` (`post` envía un formulario), `note` (aviso debajo del botón) y
    `withdrawUrl` (ofrece "Darme de baja", con confirmación) y `observation` (lo que le escribió la Oficina de Becas).
--}}
@props([
    'tone' => 'brand',
    'image',
    'tag',
    'title',
    'description',
    'period' => null,
    'status' => null,
    'statusTone' => 'neutral',
    'actionLabel' => null,
    'actionUrl' => null,
    'note' => null,
    'actionMethod' => 'get',
    'withdrawUrl' => null,
    'observation' => null,
])

@php
    $tones = [
        'brand' => ['border' => 'border-indigo-300', 'icon' => 'text-indigo-300', 'badge' => 'brand'],
        'accent' => ['border' => 'border-pink-300', 'icon' => 'text-pink-300', 'badge' => 'accent'],
        'neutral' => ['border' => 'border-gray-300', 'icon' => 'text-gray-300', 'badge' => 'neutral'],
    ];
    $style = $tones[$tone] ?? $tones['brand'];
    $interactive = $attributes->has('onclick');
@endphp

<div {{ $attributes
    ->merge($interactive ? ['role' => 'button', 'tabindex' => 0, 'onkeydown' => "if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }"] : [])
    ->class([
        'relative overflow-hidden rounded-2xl p-6 flex flex-col justify-between min-h-52 bg-slate-50 border-l-4 hover:shadow-lg',
        $style['border'],
        'cursor-pointer' => $interactive,
    ]) }}>
    <div class="relative z-10">
        <img class="rounded-base h-48 w-96 object-cover" src="{{ asset('img/'.$image) }}" alt="">

        <div class="mb-2 mt-4 flex flex-wrap gap-2">
            <x-ui.badge :tone="$style['badge']">{{ $tag }}</x-ui.badge>

            @if ($status)
                <x-ui.badge :tone="$statusTone">{{ $status }}</x-ui.badge>
            @endif
        </div>

        <h3 class="text-xl font-semibold text-slate-800 mb-1">{{ $title }}</h3>
        <p class="text-sm text-slate-600 mb-4">{{ $description }}</p>

        @if ($period)
            <p class="text-xs text-slate-500">Período de inscripción</p>
            <p class="text-sm font-medium text-slate-800 mb-4">{{ $period }}</p>
        @endif

        @if ($observation)
            <div class="mb-4 rounded-xl bg-white p-3 text-sm text-slate-700 border border-slate-200">
                <p class="text-xs font-semibold text-slate-500">Observación de la Oficina de Becas</p>
                <p class="mt-1 whitespace-pre-line">{{ $observation }}</p>
            </div>
        @endif

        @if ($actionLabel)
            @if ($actionUrl && $actionMethod === 'post')
                <form method="POST" action="{{ $actionUrl }}">
                    @csrf
                    <x-ui.button type="submit" shine>{{ $actionLabel }}</x-ui.button>
                </form>
            @elseif ($actionUrl)
                <x-ui.button :href="$actionUrl" shine>{{ $actionLabel }}</x-ui.button>
            @else
                <x-ui.button disabled class="opacity-50 cursor-not-allowed!">{{ $actionLabel }}</x-ui.button>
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

    @isset($icon)
        <div class="absolute -bottom-3 -right-3 -rotate-12 pointer-events-none {{ $style['icon'] }}">
            {{ $icon }}
        </div>
    @endisset
</div>
