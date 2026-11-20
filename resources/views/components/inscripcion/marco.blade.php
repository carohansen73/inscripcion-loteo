{{--
    Marco de todas las pantallas del formulario: título, barra de progreso, el contenido del paso
    (el $slot) y los enlaces "Darme de baja". Se arma con App\Services\PasosService::marcoDe().

    Uso:  <x-inscripcion.marco :marco="$marco" titulo="Tus datos"> ...formulario del paso... </x-inscripcion.marco>

    Dónde tocar:
      - Qué pasos hay y a dónde lleva cada uno: PasosService.
      - Qué pasos se tildan como completos: EnvioService.
      - Cómo se ve la barra de progreso o el cartel de baja: este archivo.
--}}
@props(['marco', 'titulo'])

@php
    $total = count($marco['pasos']);
    $porcentaje = (int) round($marco['numero'] / $total * 100);
@endphp

<x-ui.section class="max-w-3xl mx-auto px-5 sm:px-6 lg:px-8 py-10">
    <a href="{{ $marco['urlSalida'] }}" class="text-sm text-slate-500 hover:text-brand">← Volver a Mi panel</a>

    <nav aria-label="Progreso de la inscripción" class="mt-4">
        @if ($marco['beca'])
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Inscripción a la {{ $marco['beca'] }}</p>
        @endif
        <p class="text-sm font-medium text-brand">Paso {{ $marco['numero'] }} de {{ $total }}</p>

        <div class="mt-2 h-2 rounded-full bg-slate-200" role="progressbar"
             aria-valuemin="1" aria-valuemax="{{ $total }}" aria-valuenow="{{ $marco['numero'] }}">
            <div class="h-2 rounded-full bg-brand" style="width: {{ $porcentaje }}%"></div>
        </div>

        <ol class="mt-3 hidden gap-x-4 gap-y-1 text-xs text-slate-500 sm:flex sm:flex-wrap">
            @foreach ($marco['pasos'] as $paso)
                <li @class(['font-semibold text-brand' => $loop->iteration === $marco['numero']])>
                    @if ($paso->url && $loop->iteration !== $marco['numero'])
                        <a href="{{ $paso->url }}" class="hover:text-brand">{{ $loop->iteration }}. {{ $paso->titulo }}</a>
                    @else
                        {{ $loop->iteration }}. {{ $paso->titulo }}
                    @endif
                    @if (in_array($paso->clave, $marco['completos'], true))
                        <span class="text-green-700" aria-hidden="true">✓</span><span class="sr-only">(completo)</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    <h1 class="mt-6 text-3xl font-bold text-slate-800">{{ $titulo }}</h1>

    {{-- Si la Oficina de Becas pidió correcciones, se recuerda qué falta en todos los pasos. --}}
    @foreach ($marco['observaciones'] as $observacion)
        <div role="status" class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-slate-800">
            <p class="font-semibold">La Oficina de Becas pidió correcciones en la {{ $observacion['nombre'] }}:</p>
            <p class="mt-1 whitespace-pre-line">{{ $observacion['texto'] }}</p>
        </div>
    @endforeach

    {{ $slot }}

    {{-- Fuera del formulario del paso (no se pueden anidar formularios). --}}
    @if ($marco['bajas'])
        <div class="mt-10 border-t border-slate-200 pt-4 space-y-1">
            @foreach ($marco['bajas'] as $baja)
                <form method="POST" action="{{ $baja['url'] }}"
                      data-confirmar="¿Seguro que querés darte de baja de la {{ $baja['nombre'] }}? Si es la única beca que pediste, se borran todos tus datos y archivos y vas a tener que volver a cargarlos si te inscribís de nuevo.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs text-slate-500 underline hover:text-red-600 cursor-pointer">
                        Darme de baja de la {{ $baja['nombre'] }}
                    </button>
                </form>
            @endforeach
        </div>
    @endif
</x-ui.section>
