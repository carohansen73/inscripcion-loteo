{{--
    Instituciones: el listado del desplegable del paso Estudios, en el orden en que se ofrece a los alumnos. Cuando un
    alumno elige "Otra" y escribe el nombre, la institución se agrega sola acá (activa y al final): por eso hace falta
    revisar de vez en cuando y unificar las repetidas. Desactivar una la saca del desplegable para los alumnos nuevos sin
    tocar las inscripciones que ya la tienen elegida.
    Dónde tocar: columnas y filtros acá; las reglas y la consulta en App\Services\GestionDeInstitucionesService.
--}}
<x-admin-layout titulo="Instituciones">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-sm text-slate-600">
            Es el listado que ven los alumnos en el paso <strong>Estudios</strong>. Si un alumno elige "Otra" y escribe una institución,
            se agrega acá sola: revisalas de vez en cuando y <strong>unificá las repetidas</strong>. Una institución desactivada ya no se
            ofrece, pero las inscripciones que la tienen elegida la conservan.
        </p>
        <a href="{{ route('admin.instituciones.nueva') }}" class="rounded-xl bg-brand-strong px-4 py-3 text-sm font-medium text-white hover:opacity-90">Agregar institución</a>
    </div>

    <form method="GET" action="{{ route('admin.instituciones.index') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[2fr_1fr_auto]">
        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100" placeholder="Nombre de la institución" />
        </div>

        <div>
            <label for="estado" class="mb-1 block text-xs font-medium text-slate-600">Estado</label>
            <x-ui.select id="estado" name="estado">
                <option value="">Todas</option>
                <option value="activas" @selected(($filtros['estado'] ?? null) === 'activas')>Activas</option>
                <option value="inactivas" @selected(($filtros['estado'] ?? null) === 'inactivas')>Desactivadas</option>
            </x-ui.select>
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Filtrar</x-ui.button>
            @if ($filtros !== [])
                <a href="{{ route('admin.instituciones.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Instituciones del formulario de Estudios</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Orden</th>
                    <th scope="col" class="px-4 py-3 font-medium">Institución</th>
                    <th scope="col" class="px-4 py-3 font-medium">Estado</th>
                    <th scope="col" class="px-4 py-3 font-medium">Inscripciones</th>
                    <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($instituciones as $institucion)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $institucion->sort }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $institucion->name }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge :tone="$institucion->is_active ? 'brand' : 'neutral'">{{ $institucion->is_active ? 'Activa' : 'Desactivada' }}</x-ui.badge>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $institucion->inscriptions_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('admin.instituciones.editar', $institucion) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-strong ring-1 ring-brand/30 hover:bg-brand/10">
                                    Editar<span class="sr-only"> {{ $institucion->name }}</span>
                                </a>

                                <form method="POST" action="{{ route('admin.instituciones.estado', $institucion) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-300 hover:bg-slate-100">
                                        {{ $institucion->is_active ? 'Desactivar' : 'Activar' }}<span class="sr-only"> {{ $institucion->name }}</span>
                                    </button>
                                </form>

                                <a href="{{ route('admin.instituciones.unificar', $institucion) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-300 hover:bg-slate-100">
                                    Unificar<span class="sr-only"> {{ $institucion->name }} con otra</span>
                                </a>

                                @if ($institucion->inscriptions_count === 0)
                                    <form method="POST" action="{{ route('admin.instituciones.eliminar', $institucion) }}"
                                          onsubmit="return confirm('¿Eliminar esta institución? Nadie la tiene elegida. No se puede deshacer.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50">
                                            Eliminar<span class="sr-only"> {{ $institucion->name }}</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'Todavía no hay instituciones.' : 'No hay instituciones que coincidan con la búsqueda.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $instituciones->links() }}</div>
</x-admin-layout>
