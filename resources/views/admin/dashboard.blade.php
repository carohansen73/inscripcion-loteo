{{-- Inicio del panel de administración: cuántas becas hay en cada estado en la convocatoria actual. --}}
<x-admin-layout titulo="Inicio">
    @if ($convocatoria === null)
        <p class="rounded-xl bg-white p-6 text-sm text-slate-600 shadow-sm">Todavía no hay una convocatoria cargada.</p>
    @else
        <p class="mb-6 text-sm text-slate-600">
            Convocatoria {{ $convocatoria->year }} ·
            {{ $convocatoria->isOpen() ? 'abierta' : 'cerrada' }}.
            Se cuentan solo las inscripciones ya enviadas.
        </p>

        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($becas as $beca)
                <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="beca-{{ $loop->index }}">
                    <div class="flex items-baseline justify-between">
                        <h2 id="beca-{{ $loop->index }}" class="text-base font-semibold text-slate-800">{{ $beca['nombre'] }}</h2>
                        <p class="text-sm text-slate-500">{{ $beca['total'] }} {{ $beca['total'] === 1 ? 'enviada' : 'enviadas' }}</p>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3">
                        @foreach ($beca['estados'] as $estado)
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt><x-ui.badge :tone="$estado['tono']">{{ $estado['etiqueta'] }}</x-ui.badge></dt>
                                <dd class="mt-2 text-2xl font-bold text-slate-800">{{ $estado['cantidad'] }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    {{-- Las que el alumno corrigió y están esperando que alguien las vuelva a revisar. --}}
                    @if ($beca['corregidas'] > 0 && $beca['ruta'])
                        <a href="{{ route($beca['ruta'], ['estado' => 'en_revision', 'corregida' => 'si']) }}"
                           class="mt-4 flex items-center justify-between rounded-xl bg-indigo-50 px-4 py-3 text-sm font-medium text-brand-strong hover:bg-indigo-100">
                            <span>{{ $beca['corregidas'] }} {{ $beca['corregidas'] === 1 ? 'corregida por el alumno' : 'corregidas por el alumno' }}, esperando revisión</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</x-admin-layout>
