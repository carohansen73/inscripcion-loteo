{{--
    Listado de inscripciones de una beca (Estudio o Transporte) con buscador y filtros.
    Es la misma vista para las dos; las diferencias (columnas de estudio) se marcan con $tipo.
    Los filtros viajan en la URL (GET), así que se puede guardar o compartir un listado ya filtrado.
    Los botones de arriba filtran por estado y muestran cuántas hay.
    Dónde tocar: columnas y filtros acá; la consulta en App\Services\BandejaService.
--}}
@use('App\Enums\ScholarshipStatus')
@use('App\Enums\ScholarshipType')

<x-admin-layout :titulo="'Inscripciones · '.$beca->name">
    {{-- Botones de estado con la cantidad: reemplazan a los listados del sitio viejo (pendientes, aceptadas, rechazadas...). --}}
    @php
        $otrosFiltros = collect($filtros)->except('estado')->all();
        $estadoElegido = $filtros['estado'] ?? null;
        $claseBoton = fn (bool $activo) => $activo
            ? 'bg-brand-strong text-white'
            : 'bg-white text-slate-700 hover:bg-slate-100';
    @endphp
    {{-- Arriba: los botones de estado y, a la derecha, la descarga en Excel de esta beca (con el estado elegido). --}}
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <nav aria-label="Filtrar por estado" class="flex flex-wrap gap-2">
        <a href="{{ route($ruta, $otrosFiltros) }}" @if ($estadoElegido === null) aria-current="page" @endif
           class="rounded-full px-4 py-1.5 text-sm font-medium shadow-sm {{ $claseBoton($estadoElegido === null) }}">
            Todas ({{ array_sum($cantidades) }})
        </a>
        @foreach ($estados as $estado)
            <a href="{{ route($ruta, $otrosFiltros + ['estado' => $estado->value]) }}" @if ($estadoElegido === $estado->value) aria-current="page" @endif
               class="rounded-full px-4 py-1.5 text-sm font-medium shadow-sm {{ $claseBoton($estadoElegido === $estado->value) }}">
                {{ $estado->label() }} ({{ $cantidades[$estado->value] }})
            </a>
        @endforeach
    </nav>

        {{-- Baja las inscripciones de ESTA beca (en cualquier estado, o solo en el estado elegido arriba). Lo que se escribe
             en el buscador y los demás filtros no se aplican al archivo (la exportación solo filtra por beca y estado). --}}
        <a href="{{ route('admin.exportar-inscripciones.descargar', ['beca' => $tipo->value] + ($estadoElegido !== null ? ['estado' => $estadoElegido] : [])) }}"
           class="inline-flex items-center rounded-xl bg-brand px-4 py-2 text-sm font-medium text-white hover:opacity-90"
           title="Descarga un Excel con las inscripciones de {{ $beca->name }}{{ $estadoElegido !== null ? ' en el estado elegido' : '' }}. No aplica el buscador ni los demás filtros.">
            Descargar Excel{{ $estadoElegido !== null ? ' ('.ScholarshipStatus::from($estadoElegido)->label().')' : '' }}
        </a>
    </div>

    <form method="GET" action="{{ route($ruta) }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        @if ($estadoElegido !== null)
            <input type="hidden" name="estado" value="{{ $estadoElegido }}">
        @endif

        <div class="sm:col-span-2">
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100"
                        placeholder="DNI, CUIL, nombre, apellido o número" />
        </div>

        <div class="sm:col-span-2">
            <label for="institucion" class="mb-1 block text-xs font-medium text-slate-600">Institución</label>
            <x-ui.select id="institucion" name="institucion">
                <option value="">Todas</option>
                @foreach ($instituciones as $institucion)
                    <option value="{{ $institucion->id }}" @selected((int) ($filtros['institucion'] ?? 0) === $institucion->id)>{{ $institucion->name }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div>
            <label for="revisada_por" class="mb-1 block text-xs font-medium text-slate-600">Revisada por</label>
            <x-ui.select id="revisada_por" name="revisada_por">
                <option value="">Cualquiera</option>
                <option value="ninguno" @selected(($filtros['revisada_por'] ?? null) === 'ninguno')>Sin revisar</option>
                @foreach ($revisores as $revisor)
                    <option value="{{ $revisor->id }}" @selected((string) ($filtros['revisada_por'] ?? '') === (string) $revisor->id)>{{ $revisor->email }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div>
            <label for="renovacion" class="mb-1 block text-xs font-medium text-slate-600">Renovación</label>
            <x-ui.select id="renovacion" name="renovacion">
                <option value="">Todas</option>
                <option value="si" @selected(($filtros['renovacion'] ?? null) === 'si')>Solo renovaciones</option>
                <option value="no" @selected(($filtros['renovacion'] ?? null) === 'no')>Solo primera vez</option>
            </x-ui.select>
        </div>

        <div>
            <label for="hermanos" class="mb-1 block text-xs font-medium text-slate-600">Hermanos</label>
            <x-ui.select id="hermanos" name="hermanos">
                <option value="">Todas</option>
                <option value="si" @selected(($filtros['hermanos'] ?? null) === 'si')>Con hermanos inscriptos</option>
                <option value="no" @selected(($filtros['hermanos'] ?? null) === 'no')>Sin hermanos</option>
            </x-ui.select>
        </div>

        <div>
            <label for="corregida" class="mb-1 block text-xs font-medium text-slate-600">Correcciones</label>
            <x-ui.select id="corregida" name="corregida">
                <option value="">Todas</option>
                <option value="si" @selected(($filtros['corregida'] ?? null) === 'si')>Corregidas por el alumno</option>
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

    <p class="mb-3 text-xs text-slate-600">
        <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 font-bold text-amber-800" aria-hidden="true">!</span>
        Tiene documentos rechazados y falta pedirle al alumno que los corrija.
        <x-ui.badge tone="brand">Corregida</x-ui.badge> El alumno volvió a enviar después de las correcciones.
    </p>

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
                            <a href="{{ \App\Services\DetalleAdminService::url($inscripcion, $tipo) }}" class="text-brand-strong hover:underline">{{ $inscripcion->reference }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $inscripcion->applicant->full_name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $inscripcion->applicant->document_number }}</td>
                        <td class="px-4 py-3">{{ $inscripcion->institution?->name ?? $inscripcion->institution_other ?? '—' }}</td>
                        @if ($tipo === ScholarshipType::Estudio)
                            <td class="px-4 py-3">{{ $inscripcion->career ?? '—' }}</td>
                        @endif
                        <td class="whitespace-nowrap px-4 py-3">
                            <x-ui.badge :tone="$fila->status->tone()">{{ $fila->status->label() }}</x-ui.badge>
                            @if ($fila->status === ScholarshipStatus::EnRevision && $fila->corrected_at)
                                <x-ui.badge tone="brand">Corregida</x-ui.badge>
                            @endif
                            @if ($fila->hay_rechazados)
                                <span title="Tiene documentos rechazados: falta pedir correcciones al alumno"
                                      class="ml-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-800">!<span class="sr-only"> Tiene documentos rechazados: falta pedir correcciones al alumno</span></span>
                            @endif
                        </td>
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
