{{--
    Historial de las inscripciones: quién revisó cada documento, quién decidió cada beca, quién miró una cuenta de cobro,
    cambios de estado... Es lo que no se muestra en la ficha para no cargar a quien revisa todos los días. Solo lectura.
    Se usa cuando hay un problema y hay que saber qué pasó o quién fue.
    Dónde tocar: columnas y filtros acá; qué eventos existen, en App\Enums\InscriptionEventType; la consulta, en
    App\Services\AuditoriaService::listarHistorialDeInscripciones().
--}}
<x-admin-layout titulo="Auditoría">
    @include('admin.auditoria._pestanas')

    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Todo lo que se hizo en las inscripciones, y quién lo hizo. Lo más nuevo primero. Sirve para buscar qué pasó cuando hay un
        problema; no hace falta mirarlo en el día a día.
    </p>

    <form method="GET" action="{{ route('admin.auditoria.inscripciones') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[1.2fr_1.2fr_1.2fr_1fr_1fr_auto]">
        <div>
            <label for="tipo" class="mb-1 block text-xs font-medium text-slate-600">Qué pasó</label>
            <x-ui.select id="tipo" name="tipo">
                <option value="">Todo</option>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo->value }}" @selected(($filtros['tipo'] ?? null) === $tipo->value)>{{ $tipo->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Quién lo hizo</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100" placeholder="Email o nombre" />
        </div>

        <div>
            <label for="inscripcion" class="mb-1 block text-xs font-medium text-slate-600">Inscripción</label>
            <x-ui.input id="inscripcion" name="inscripcion" :value="$filtros['inscripcion'] ?? ''" maxlength="100" placeholder="N.º, nombre o DNI del alumno" />
        </div>

        <div>
            <label for="desde" class="mb-1 block text-xs font-medium text-slate-600">Desde</label>
            <x-ui.input id="desde" name="desde" type="date" :value="$filtros['desde'] ?? ''" />
        </div>

        <div>
            <label for="hasta" class="mb-1 block text-xs font-medium text-slate-600">Hasta</label>
            <x-ui.input id="hasta" name="hasta" type="date" :value="$filtros['hasta'] ?? ''" />
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Filtrar</x-ui.button>
            @if ($filtros !== [])
                <a href="{{ route('admin.auditoria.inscripciones') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Historial de las inscripciones</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Cuándo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Quién</th>
                    <th scope="col" class="px-4 py-3 font-medium">Inscripción</th>
                    <th scope="col" class="px-4 py-3 font-medium">Qué pasó</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($eventos as $evento)
                    @php($inscripcion = $evento->inscription)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $evento->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            @if ($evento->actor)
                                <p class="font-medium text-slate-800">{{ $evento->actor->display_name }}</p>
                                <p class="text-xs text-slate-500">{{ $evento->actor->email }}</p>
                            @else
                                <span class="text-slate-500">Sistema</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($inscripcion)
                                @if ($inscripcion->trashed())
                                    <p class="font-medium text-slate-800">{{ $inscripcion->reference ?? 'Borrador' }}</p>
                                @else
                                    <a href="{{ route('admin.inscripciones.ver', $inscripcion) }}" class="font-medium text-brand-strong hover:underline">{{ $inscripcion->reference ?? 'Borrador' }}</a>
                                @endif
                                <p class="text-xs text-slate-500">{{ $inscripcion->applicant?->full_name ?? '—' }}</p>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge tone="neutral">{{ $evento->type->label() }}</x-ui.badge>
                            @if ($evento->from_value !== null || $evento->to_value !== null)
                                <p class="mt-1 text-slate-700">{{ $evento->from_value ?? '—' }} → {{ $evento->to_value ?? '—' }}</p>
                            @endif
                            @if ($evento->message)
                                <p class="mt-1 text-slate-600">{{ $evento->message }}</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'Todavía no hay registros.' : 'No hay registros que coincidan con los filtros.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $eventos->links() }}</div>
</x-admin-layout>
