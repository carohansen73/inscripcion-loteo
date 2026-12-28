{{--
    "Mi panel": estado de la inscripción, plano de pasos, documentación, fechas y contacto.
    Todavía no se guarda la inscripción, así que los pasos se muestran siempre como pendientes.
--}}
@php
    $estado = $inscripcion?->estado;
    $puedeCargar = $estado === null || $estado->admiteCambios();

    [$texto, $boton] = match ($estado) {
        null => ['Todavía no empezaste tu inscripción. Podés completarla de a poco.', 'Comenzar inscripción'],
        \App\Enums\EstadoInscripcion::Borrador => ['Tenés la inscripción sin enviar.', 'Continuar inscripción'],
        \App\Enums\EstadoInscripcion::Incompleta => ['La oficina te pidió correcciones.', 'Corregir inscripción'],
        \App\Enums\EstadoInscripcion::EnRevision => ['Recibimos tu inscripción y la estamos revisando.', null],
        \App\Enums\EstadoInscripcion::Aceptada => ['Tu inscripción fue aceptada: participás del sorteo.', null],
        \App\Enums\EstadoInscripcion::Rechazada => ['Tu inscripción fue rechazada.', null],
    };

    // Los pasos que se completan (sin "Revisar y enviar").
    $pasos = array_filter(\App\Enums\PasoInscripcion::cases(), fn ($paso) => $paso !== \App\Enums\PasoInscripcion::Revisar);

    $fechas = ['Cierre de la inscripción', 'Publicación del listado', 'Sorteo'];

    $documentos = [
        'Tu DNI y el de cada integrante de tu grupo familiar',
        'Constancia de residencia',
        'Comprobantes de ingresos',
        'Datos, DNI e ingresos del fiador',
        'Declaraciones juradas firmadas',
    ];
@endphp

<x-app-layout>
    {{-- Encabezado: estado de la inscripción y qué hacer ahora. --}}
    <div class="bg-secondary text-white">
        <div class="mx-auto max-w-6xl px-5 pt-10 sm:px-6 lg:px-8 {{ $puedeCargar ? 'pb-24' : 'pb-12' }}">
            <p class="text-blue-200">Hola{{ $nombre ? ', '.$nombre : '' }}</p>
            <h1 class="mt-2 max-w-2xl text-balance font-display text-2xl font-extrabold leading-tight sm:text-4xl">{{ $texto }}</h1>

            <dl class="mt-5 flex flex-wrap gap-x-8 gap-y-2 text-sm">
                <div class="flex gap-2">
                    <dt class="text-blue-300">Estado</dt>
                    <dd class="font-semibold">{{ $estado?->etiqueta() ?? 'Sin comenzar' }}</dd>
                </div>
                @if ($inscripcion?->numero)
                    <div class="flex gap-2">
                        <dt class="text-blue-300">Número de inscripción</dt>
                        <dd class="font-semibold">{{ $inscripcion->numero }}</dd>
                    </div>
                @endif
            </dl>

            @if ($estado && $inscripcion->mensaje_oficina)
                <p class="mt-5 max-w-2xl whitespace-pre-line rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-slate-800">{{ $inscripcion->mensaje_oficina }}</p>
            @endif

            @if ($boton)
                <x-ui.button variant="libre" :href="route('inscripcion.paso', 'datos')" class="mt-7 bg-white text-secondary hover:bg-blue-100 focus-visible:ring-offset-secondary">{{ $boton }}</x-ui.button>
            @endif
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-5 sm:px-6 lg:px-8">

        {{-- Plano: cada paso es una parcela de la manzana y "Revisar y enviar" la cierra. --}}
        @if ($puedeCargar)
            <section aria-labelledby="titulo-pasos" class="-mt-14 rounded-2xl bg-white p-3 shadow-lg shadow-blue-950/10 sm:p-4">
                <h2 id="titulo-pasos" class="sr-only">Pasos de tu inscripción</h2>

                <ol class="grid gap-2 lg:grid-cols-5">
                    @foreach ($pasos as $paso)
                        <li>
                            <a href="{{ route('inscripcion.paso', $paso) }}"
                               class="group flex h-full items-center gap-4 rounded-lg border-2 border-dashed border-blue-300 p-4 transition-colors hover:border-solid hover:border-brand hover:bg-blue-50 focus:outline-hidden focus-visible:border-solid focus-visible:border-brand focus-visible:bg-blue-50 lg:min-h-32 lg:flex-col lg:items-start lg:justify-between">
                                <span>
                                    <span class="block w-7 font-display text-3xl font-extrabold text-brand">{{ $paso->numero() }}</span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block font-semibold text-secondary">{{ $paso->titulo() }}</span>
                                    <span class="block text-sm text-slate-500">Pendiente</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ol>

                <a href="{{ route('inscripcion.paso', \App\Enums\PasoInscripcion::Revisar) }}"
                   class="mt-2 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 rounded-lg bg-blue-50 px-4 py-3 transition-colors hover:bg-blue-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand">
                    <span class="font-semibold text-secondary">{{ \App\Enums\PasoInscripcion::Revisar->titulo() }}</span>
                    <span class="text-sm text-slate-600">Cuando completes los {{ count($pasos) }} pasos. Podés cargarlos de a poco.</span>
                </a>
            </section>
        @endif

        <div class="grid gap-12 py-12 lg:grid-cols-5">
            @if ($puedeCargar)
                <section class="lg:col-span-3">
                    <h2 class="font-display text-xl font-bold text-secondary">Antes de empezar, tené a mano</h2>
                    <ul class="mt-4 divide-y divide-slate-200 border-y border-slate-200">
                        @foreach ($documentos as $documento)
                            <li class="flex items-start gap-3 py-3 text-slate-700">
                                <x-icons.circulo-punteado class="mt-0.5 h-5 w-5 shrink-0 text-blue-400" />
                                {{ $documento }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="{{ $puedeCargar ? 'lg:col-span-2' : 'lg:col-span-5' }}">
                <h2 class="font-display text-xl font-bold text-secondary">Fechas importantes</h2>
                <ol class="mt-5">
                    @foreach ($fechas as $fecha)
                        <li class="relative pb-7 pl-8 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute left-[7px] top-5 h-full w-0.5 bg-blue-200" aria-hidden="true"></span>
                            @endunless
                            <span class="absolute left-0 top-1 h-4 w-4 rounded-full border-2 border-brand bg-white" aria-hidden="true"></span>
                            <p class="font-semibold text-slate-800">{{ $fecha }}</p>
                            <p class="text-sm text-slate-500">A confirmar</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>

    <x-contact-form />
</x-app-layout>
