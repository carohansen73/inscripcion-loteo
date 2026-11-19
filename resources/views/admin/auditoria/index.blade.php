{{--
    Auditoría: quién hizo cada cambio importante en el panel (usuarios, roles, permisos, fechas de las convocatorias y
    descargas de archivos con datos). Solo lectura: los registros no se modifican ni se borran. Nunca muestra datos
    personales de los alumnos.
    Dónde tocar: columnas y filtros acá; qué hechos existen en App\Enums\AuditEvent; cómo se explica cada uno en
    App\Services\AuditoriaService::describir().
--}}
<x-admin-layout titulo="Auditoría">
    @include('admin.auditoria._pestanas')

    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Quién hizo cada cambio importante: usuarios, roles, permisos, fechas de las convocatorias y descargas de archivos con
        datos. Lo más nuevo primero. Los registros no se pueden modificar ni borrar.
    </p>

    <form method="GET" action="{{ route('admin.auditoria.index') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[1.2fr_1.5fr_1fr_1fr_auto]">
        <div>
            <label for="evento" class="mb-1 block text-xs font-medium text-slate-600">Qué pasó</label>
            <x-ui.select id="evento" name="evento">
                <option value="">Todo</option>
                @foreach ($eventos as $evento)
                    <option value="{{ $evento->value }}" @selected(($filtros['evento'] ?? null) === $evento->value)>{{ $evento->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Quién lo hizo</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100" placeholder="Email o nombre" />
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
                <a href="{{ route('admin.auditoria.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Registro de cambios importantes</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Cuándo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Quién</th>
                    <th scope="col" class="px-4 py-3 font-medium">Qué pasó</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($registros as $registro)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $registro->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            @if ($registro->actor)
                                <p class="font-medium text-slate-800">{{ $registro->actor->display_name }}</p>
                                <p class="text-xs text-slate-500">{{ $registro->actor->email }}</p>
                            @else
                                <span class="text-slate-500">Sistema</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge tone="neutral">{{ $registro->event->label() }}</x-ui.badge>
                            <p class="mt-1 text-slate-700">{{ $auditoria->describir($registro) }}</p>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'Todavía no hay registros.' : 'No hay registros que coincidan con los filtros.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $registros->links() }}</div>
</x-admin-layout>
