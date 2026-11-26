{{--
    Marco de todas las pantallas del formulario: título, barra de progreso, el contenido del paso
    (el $slot) y los enlaces "Darme de baja". Se arma con App\Services\PasosService::marcoDe().

    Uso:  <x-inscripcion.marco :marco="$marco" titulo="Tus datos"> ...formulario del paso... </x-inscripcion.marco>

    Dónde tocar:
      - Qué pasos hay y a dónde lleva cada uno: PasosService.
      - Qué pasos se tildan como completos: EnvioService.
      - Cómo se ve la barra de progreso o el cartel de baja: este archivo.
      - Encabezado de color: el título y la bajada se cambian con las
        props `encabezado` y `bajada` (ej. para el seguimiento). Encabezado y cards comparten ancho (max-w-4xl).
      - Son dos cards sobre fondo gris: la 1 (progreso y pasos) y la 2 (título, avisos, formulario y bajas). Para
        cambiar su aspecto (bordes, sombra, espacio), tocar las clases de esos dos contenedores.
--}}
@props(['marco', 'titulo', 'encabezado' => 'Formulario de inscripción', 'bajada' => null])

@php
    $total = count($marco['pasos']);
    $porcentaje = (int) round($marco['numero'] / $total * 100);
@endphp

<x-ui.section class="bg-slate-100 pb-10">

{{-- Encabezado: el texto sale de la beca que se está completando (`$marco['beca']`). --}}
<div class="bg-gradient-to-r from-brand-strong to-brand-light pb-24 pt-10 text-white">
    <div class="mx-auto max-w-4xl px-5 sm:px-6 lg:px-8">
        <a href="{{ $marco['urlSalida'] }}" class="inline-block text-sm text-slate-200 hover:text-slate-100">← Volver a Mi panel</a>
        <p class="mt-1 text-sm opacity-80">
            Becas Tres Arroyos @if ($marco['beca'])· {{ $marco['beca'] }}@endif
        </p>
        <h1 class="mt-1 text-3xl font-bold">{{ $encabezado }}</h1>
        <p class="mt-1 opacity-90">{{ $bajada ?? "Completá los {$total} pasos. Podés guardar y seguir después." }}</p>
    </div>
</div>


<div class="mx-auto -mt-16 max-w-4xl space-y-6 px-5 sm:px-6 lg:px-8">

    {{-- Card 1: dónde está el alumno (progreso y pasos). --}}
    <nav aria-label="Progreso de la inscripción" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

        <p class="text-sm font-medium text-brand">Paso {{ $marco['numero'] }} de {{ $total }}</p>

        <div class="mt-2 h-2 rounded-full bg-slate-200" role="progressbar"
             aria-valuemin="1" aria-valuemax="{{ $total }}" aria-valuenow="{{ $marco['numero'] }}">
            <div class="h-2 rounded-full bg-brand" style="width: {{ $porcentaje }}%"></div>
        </div>

        {{-- Cada paso: un ícono en un círculo y debajo su nombre (el nombre se oculta en pantallas muy chicas).
             Círculo: violeta el paso actual, verde los completos, gris el resto. Los íconos salen de config/becas.php → iconos_de_pasos. --}}
        <ol class="mt-4 flex items-start justify-between gap-1">
            @foreach ($marco['pasos'] as $paso)
                @php
                    $esActual = $loop->iteration === $marco['numero'];
                    $estaCompleto = in_array($paso->clave, $marco['completos'], true);
                    $colorCirculo = $esActual ? 'bg-brand text-white' : ($estaCompleto ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-400');
                    $icono = config('becas.iconos_de_pasos.'.$paso->clave, 'circulo-punteado');
                @endphp
                <li class="flex min-w-0 flex-1 flex-col items-center gap-1.5 text-center">
                    @if ($paso->url && ! $esActual)
                        <a href="{{ $paso->url }}" class="group flex flex-col items-center gap-1.5">
                    @endif
                    <span class="relative grid h-10 w-10 place-items-center rounded-full transition {{ $colorCirculo }}">
                        <x-dynamic-component :component="'icons.'.$icono" class="h-5 w-5" />
                        @if ($estaCompleto)
                            {{-- Tilde chica arriba a la derecha del círculo. --}}
                            <span class="absolute -right-1 -top-1 grid h-4 w-4 place-items-center rounded-full bg-emerald-500 text-[10px] leading-none text-white" aria-hidden="true">✓</span>
                            <span class="sr-only">(completo)</span>
                        @endif
                    </span>
                    <span @class(['hidden text-xs sm:block', 'font-semibold text-brand' => $esActual, 'font-medium text-slate-500' => ! $esActual, 'group-hover:text-brand' => $paso->url && ! $esActual])>{{ $paso->titulo }}</span>
                    @if (! $esActual)
                        <span class="sr-only sm:hidden">{{ $paso->titulo }}</span>
                    @endif
                    @if ($paso->url && ! $esActual)
                        </a>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    {{-- Card 2: el paso (título, avisos y formulario) y, al pie, las bajas. --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
    <h2 class="text-3xl font-bold text-slate-800">{{ $titulo }}</h2>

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
    </div>
</div>
</x-ui.section>
