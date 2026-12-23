{{--
    Marco de todas las pantallas del formulario: encabezado, barra de progreso y el contenido del paso ($slot).

    Uso:  <x-inscripcion.marco :paso="$paso"> ...formulario del paso... </x-inscripcion.marco>

    Qué pasos hay, su título y su ícono: App\Enums\PasoInscripcion.
--}}
@props(['paso'])

@php
    $pasos = \App\Enums\PasoInscripcion::cases();
    $total = count($pasos);
@endphp

<x-ui.section class="bg-slate-100 pb-10">

    <div class="bg-gradient-to-r from-brand-strong to-brand-light pb-24 pt-10 text-white">
        <div class="mx-auto max-w-4xl px-5 sm:px-6 lg:px-8">
            <a href="{{ route('panel') }}" class="inline-block text-sm text-slate-200 hover:text-white">← Volver a Mi inscripción</a>
            <p class="mt-1 text-sm opacity-80">Mi Lote – Mi Casa</p>
            <h1 class="mt-1 text-3xl font-bold">Formulario de inscripción</h1>
            <p class="mt-1 opacity-90">Completá los {{ $total }} pasos.</p>
        </div>
    </div>

    <div class="mx-auto -mt-16 max-w-4xl space-y-6 px-5 sm:px-6 lg:px-8">

        <nav aria-label="Progreso de la inscripción" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <p class="text-sm font-medium text-brand">Paso {{ $paso->numero() }} de {{ $total }}</p>

            <div class="mt-2 h-2 rounded-full bg-slate-200" role="progressbar"
                 aria-valuemin="1" aria-valuemax="{{ $total }}" aria-valuenow="{{ $paso->numero() }}">
                <div class="h-2 rounded-full bg-brand" style="width: {{ round($paso->numero() / $total * 100) }}%"></div>
            </div>

            <ol class="mt-4 flex items-start justify-between gap-1">
                @foreach ($pasos as $item)
                    <li class="min-w-0 flex-1 text-center">
                        <a href="{{ route('inscripcion.paso', $item) }}" class="group flex flex-col items-center gap-1.5"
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

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <h2 class="text-3xl font-bold text-slate-800">{{ $paso->titulo() }}</h2>

            {{ $slot }}
        </div>
    </div>
</x-ui.section>
