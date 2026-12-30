{{--
    Marco de todas las pantallas del formulario: encabezado, barra de progreso y el contenido del paso ($slot).

    Uso:  <x-inscripcion.marco :paso="$paso">
              <x-slot:ayuda> <x-inscripcion.ayuda ...> </x-slot:ayuda>   (opcional, va al costado en pantallas grandes)
              ...formulario del paso...
          </x-inscripcion.marco>

    Qué pasos hay, su título y su ícono: App\Enums\PasoInscripcion.
--}}
@props(['paso', 'ayuda' => null, 'volverUrl' => null, 'volverTexto' => 'Volver a Mi panel', 'inscripcion' => null, 'titulo' => null])

@php
    $pasos = \App\Enums\PasoInscripcion::cases();
    $total = count($pasos);
@endphp

<div class="pb-4">

    <div class="bg-secondary pb-20 pt-8 text-white">
        <div class="mx-auto max-w-6xl px-5 sm:px-6 lg:px-8">
<a href="{{ $volverUrl ?? route('panel') }}" class="text-sm text-blue-200 underline-offset-4 hover:text-white hover:underline">{{ $volverTexto }}</a>
            <h1 class="mt-4 font-display text-3xl font-extrabold sm:text-4xl">{{ $titulo ?? $paso->titulo() }}</h1>
        </div>
    </div>

    <div class="mx-auto -mt-12 max-w-6xl px-5 sm:px-6 lg:px-8">

        <nav aria-label="Progreso de la inscripción" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <p class="text-sm font-medium text-brand">Paso {{ $paso->numero() }} de {{ $total }}</p>

            <div class="mt-2 h-2 rounded-full bg-slate-200" role="progressbar"
                 aria-valuemin="1" aria-valuemax="{{ $total }}" aria-valuenow="{{ $paso->numero() }}">
                <div class="h-2 rounded-full bg-brand" style="width: {{ round($paso->numero() / $total * 100) }}%"></div>
            </div>

            <ol class="mt-4 flex items-start justify-between gap-1">
                @foreach ($pasos as $item)
                    <li class="min-w-0 flex-1 text-center">
                       <a href="{{ $inscripcion ? route('admin.inscripciones.presencial.paso', [$inscripcion, $item]) : route('inscripcion.paso', $item) }}" class="group flex flex-col items-center gap-1.5"
                           @if ($item === $paso) aria-current="step" @endif>
                            <span class="grid h-10 w-10 place-items-center rounded-full {{ $item === $paso ? 'bg-brand text-white' : 'bg-slate-100 text-slate-400 group-hover:text-brand' }}">
                                <x-dynamic-component :component="'icons.'.$item->icono()" class="h-5 w-5" />
                            </span>
                            <span class="hidden text-xs sm:block {{ $item === $paso ? 'font-semibold text-brand' : 'font-medium text-slate-500' }}">{{ $item->titulo() }}</span>
                            <span class="sr-only sm:hidden">{{ $item->titulo() }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-3">
            @if ($ayuda)
                <div class="lg:sticky lg:top-6 lg:order-last">{{ $ayuda }}</div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-8 {{ $ayuda ? 'lg:col-span-2' : 'lg:col-span-3' }}">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>

@unless ($inscripcion)
    <x-contact-form mapa />
@endunless
