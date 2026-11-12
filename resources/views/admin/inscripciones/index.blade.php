{{--
    Listado de inscripciones de una beca (Estudio o Transporte) con buscador y filtros.
    Es la misma vista para las dos; las diferencias (columnas de estudio) se marcan con $tipo.
    Los filtros viajan en la URL (GET), así que se puede guardar o compartir un listado ya filtrado.
    Dónde tocar: columnas y filtros acá; la consulta en App\Services\BandejaService.
--}}
@use('App\Enums\ScholarshipType')

<x-admin-layout :titulo="'Inscripciones · '.$beca->name">
    <form method="GET" action="{{ route($ruta) }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto]">
        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100"
                        placeholder="DNI, CUIL, nombre, apellido o número" />
        </div>

        <div>
            <label for="estado" class="mb-1 block text-xs font-medium text-slate-600">Estado</label>
            <x-ui.select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->value }}" @selected(($filtros['estado'] ?? null) === $estado->value)>{{ $estado->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div>
            <label for="institucion" class="mb-1 block text-xs font-medium text-slate-600">Institución</label>
            <x-ui.select id="institucion" name="institucion">
                <option value="">Todas</option>
                @foreach ($instituciones as $institucion)
                    <option value="{{ $institucion->id }}" @selected((int) ($filtros['institucion'] ?? 0) === $institucion->id)>{{ $institucion->name }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Filtrar</x-ui.button>
            @if ($filtros !== [])
                <a href="{{ route($ruta) }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Inscripciones de {{ $beca->name }}</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Número</th>
                    <th scope="col" class="px-4 py-3 font-medium">Alumno</th>
                    <th scope="col" class="px-4 py-3 font-medium">DNI</th>
                    <th scope="col" class="px-4 py-3 font-medium">Institución</th>
                    @if ($tipo === ScholarshipType::Estudio)
                        <th scope="col" class="px-4 py-3 font-medium">Carrera</th>
                    @endif
                    <th scope="col" class="px-4 py-3 font-medium">Estado</th>
                    <th scope="col" class="px-4 py-3 font-medium">Enviada</th>
                    <th scope="col" class="px-4 py-3 font-medium">Revisada por</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($filas as $fila)
                    @php($inscripcion = $fila->inscription)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-medium">
                            <a href="{{ route('admin.inscripciones.ver', $inscripcion) }}" class="text-brand-strong hover:underline">{{ $inscripcion->reference }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $inscripcion->applicant->full_name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $inscripcion->applicant->document_number }}</td>
                        <td class="px-4 py-3">{{ $inscripcion->institution?->name ?? $inscripcion->institution_other ?? '—' }}</td>
                        @if ($tipo === ScholarshipType::Estudio)
                            <td class="px-4 py-3">{{ $inscripcion->career ?? '—' }}</td>
                        @endif
                        <td class="whitespace-nowrap px-4 py-3"><x-ui.badge :tone="$fila->status->tone()">{{ $fila->status->label() }}</x-ui.badge></td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $inscripcion->submitted_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $fila->decidedBy?->email ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $tipo === ScholarshipType::Estudio ? 8 : 7 }}" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'Todavía no hay inscripciones enviadas.' : 'No hay inscripciones que coincidan con la búsqueda.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $filas->links() }}</div>
</x-admin-layout>
