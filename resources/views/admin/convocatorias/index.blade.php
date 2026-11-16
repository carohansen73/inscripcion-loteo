{{--
    Convocatorias: una por año, con las fechas de la inscripción y del seguimiento de mitad de año. Estudio y Transporte
    comparten siempre las mismas fechas. Los alumnos ven la última convocatoria que ya abrió (o, si ninguna abrió, la próxima).
    Cada año se crea una convocatoria nueva; las anteriores no se borran (tienen inscripciones).
    Dónde tocar: columnas acá; la lógica en App\Services\GestionDeConvocatoriasService; el cómo se calcula "abierta" en App\Models\Call.
--}}
<x-admin-layout titulo="Convocatorias">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-sm text-slate-600">
            Cada año hay una convocatoria nueva, con las fechas de la inscripción y del seguimiento de mitad de año (solo Estudio).
            <strong>Estudio y Transporte abren y cierran juntas.</strong> Los alumnos ven la última convocatoria que ya abrió.
        </p>
        <a href="{{ route('admin.convocatorias.nueva') }}" class="rounded-xl bg-brand-strong px-4 py-3 text-sm font-medium text-white hover:opacity-90">Nueva convocatoria</a>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Convocatorias</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Convocatoria</th>
                    <th scope="col" class="px-4 py-3 font-medium">Inscripción</th>
                    <th scope="col" class="px-4 py-3 font-medium">Seguimiento</th>
                    <th scope="col" class="px-4 py-3 font-medium">Estado</th>
                    <th scope="col" class="px-4 py-3 font-medium">Inscripciones</th>
                    <th scope="col" class="px-4 py-3 font-medium">Última modificación</th>
                    <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Acción</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($convocatorias as $convocatoria)
                    @php
                        $estado = $convocatoria->estado();
                        $esLaVigente = $vigente?->is($convocatoria) ?? false;
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{{ $convocatoria->name }}</p>
                            <p class="text-xs text-slate-500">Año {{ $convocatoria->year }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                            {{ $convocatoria->opens_at->format('d/m/Y H:i') }}<br>
                            <span class="text-slate-500">hasta</span> {{ $convocatoria->closes_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                            @if ($convocatoria->follow_up_opens_at && $convocatoria->follow_up_closes_at)
                                {{ $convocatoria->follow_up_opens_at->format('d/m/Y H:i') }}<br>
                                <span class="text-slate-500">hasta</span> {{ $convocatoria->follow_up_closes_at->format('d/m/Y H:i') }}
                            @else
                                <span class="text-slate-500">Sin fechas (cerrado)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="flex flex-wrap gap-1">
                                <x-ui.badge :tone="match ($estado) { 'abierta' => 'brand', 'proxima' => 'accent', default => 'neutral' }">
                                    {{ match ($estado) { 'abierta' => 'Abierta', 'proxima' => 'Próxima', default => 'Cerrada' } }}
                                </x-ui.badge>
                                @if ($esLaVigente)
                                    <x-ui.badge tone="neutral">La que ven los alumnos</x-ui.badge>
                                @endif
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $convocatoria->inscriptions_count }}</td>
                        <td class="px-4 py-3 text-slate-700">
                            @if ($convocatoria->lastAudit)
                                {{ $convocatoria->lastAudit->created_at->format('d/m/Y H:i') }}<br>
                                <span class="text-xs text-slate-500">{{ $convocatoria->lastAudit->actor?->display_name ?? 'Sistema' }}</span>
                            @else
                                <span class="text-slate-500">Sin registro</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.convocatorias.editar', $convocatoria) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-strong ring-1 ring-brand/30 hover:bg-brand/10">
                                Editar<span class="sr-only"> {{ $convocatoria->name }}</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Todavía no hay convocatorias. Creá la primera.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
