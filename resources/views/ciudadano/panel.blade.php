{{--
    "Mi panel": estado de la inscripción, avance, fechas, documentación y contacto.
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
    <div class="bg-gradient-to-b from-sky-100 to-slate-50">
        <div class="mx-auto max-w-6xl px-5 py-10 sm:px-6 lg:px-8">

            <h1 class="font-display text-3xl font-black text-secondary">Hola{{ $nombre ? ', '.$nombre : '' }}</h1>
            <p class="mt-1 text-slate-600">Este es el estado de tu inscripción al sorteo de lotes municipales.</p>

            <div class="mt-8 grid items-start gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">

                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <span class="inline-block rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800">{{ $estado?->etiqueta() ?? 'Sin comenzar' }}</span>
                        <p class="mt-3 text-lg text-slate-800">{{ $texto }}</p>

                        @if ($inscripcion?->numero)
                            <p class="mt-2 text-sm text-slate-600">Tu número de inscripción: <span class="font-bold text-secondary">{{ $inscripcion->numero }}</span></p>
                        @endif

                        @if ($estado && $inscripcion->mensaje_oficina)
                            <p class="mt-4 whitespace-pre-line rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-slate-800">{{ $inscripcion->mensaje_oficina }}</p>
                        @endif

                        @if ($boton)
                            <x-ui.button :href="route('inscripcion.paso', 'datos')" class="mt-5 inline-block">{{ $boton }} →</x-ui.button>
                        @endif
                    </section>

                    @if ($puedeCargar)
                        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-slate-800">Tu avance</h2>

                            <ul class="mt-3 divide-y divide-slate-100">
                                @foreach ($pasos as $paso)
                                    <li>
                                        <a href="{{ route('inscripcion.paso', $paso) }}" class="group flex items-center gap-3 py-3">
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-sky-100 text-brand">
                                                <x-dynamic-component :component="'icons.'.$paso->icono()" class="h-5 w-5" />
                                            </span>
                                            <span class="flex-1 font-medium text-slate-800 group-hover:text-brand">{{ $paso->titulo() }}</span>
                                            <span class="text-sm text-slate-500">Pendiente</span>
                                            <span class="text-brand" aria-hidden="true">→</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>

                <div class="space-y-6">
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-lg font-semibold text-slate-800">Fechas importantes</h2>
                        <dl class="mt-3 space-y-3 text-sm">
                            @foreach ($fechas as $fecha)
                                <div class="flex justify-between gap-3">
                                    <dt class="text-slate-600">{{ $fecha }}</dt>
                                    <dd class="font-semibold text-secondary">A confirmar</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    @if ($puedeCargar)
                        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-slate-800">Antes de empezar, tené a mano</h2>
                            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
                                @foreach ($documentos as $documento)
                                    <li>{{ $documento }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-contact-form />
</x-app-layout>
