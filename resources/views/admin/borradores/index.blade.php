{{--
    Borradores: inscripciones que el alumno empezó y no envió (convocatoria actual). Quien nunca empezó no aparece.
    "Habilitar" deja que el alumno la complete y la envíe aunque la convocatoria haya cerrado (pasa a "incompleta").
    Los datos del borrador no se muestran: la administración trabaja solo con lo enviado.
    Dónde tocar: columnas y filtros acá; la consulta y el aviso al alumno en App\Services\BorradoresService.
--}}
@use('App\Enums\ScholarshipType')
@use('App\Enums\UserPermission')

<x-admin-layout titulo="Borradores">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Inscripciones que el alumno empezó y todavía no envió. Con <strong>Habilitar</strong> puede completarla y enviarla
        aunque la convocatoria ya haya cerrado; se le avisa por mail. Quien nunca empezó no aparece acá.
    </p>

    <form method="GET" action="{{ route('admin.borradores.index') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[2fr_1fr_auto]">
        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100" placeholder="DNI, CUIL, nombre o apellido" />
        </div>

        <div>
            <label for="beca" class="mb-1 block text-xs font-medium text-slate-600">Beca</label>
            <x-ui.select id="beca" name="beca">
                <option value="">Todas</option>
                @foreach (ScholarshipType::cases() as $tipo)
                    <option value="{{ $tipo->value }}" @selected(($filtros['beca'] ?? null) === $tipo->value)>{{ $tipo->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Filtrar</x-ui.button>
            @if ($filtros !== [])
                <a href="{{ route('admin.borradores.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Borradores de la convocatoria actual</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Alumno</th>
                    <th scope="col" class="px-4 py-3 font-medium">DNI</th>
                    <th scope="col" class="px-4 py-3 font-medium">Beca</th>
                    <th scope="col" class="px-4 py-3 font-medium">Empezó el</th>
                    @can(UserPermission::HabilitarBorradores->value)
                        <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Acción</span></th>
                    @endcan
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($filas as $fila)
                    @php($persona = $fila->inscription->applicant)
                    <tr>
                        <td class="px-4 py-3">{{ $persona->full_name ?? 'Sin nombre cargado' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $persona->document_number }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $fila->scholarship->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $fila->inscription->created_at->format('d/m/Y') }}</td>
                        @can(UserPermission::HabilitarBorradores->value)
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.borradores.habilitar', $fila) }}"
                                      onsubmit="return confirm('¿Habilitar esta inscripción para que el alumno la complete y la envíe?')">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-brand-strong px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90">
                                        Habilitar<span class="sr-only"> la inscripción de {{ $persona->full_name ?? $persona->document_number }}</span>
                                    </button>
                                </form>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'No hay borradores en la convocatoria actual.' : 'No hay borradores que coincidan con la búsqueda.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $filas->links() }}</div>
</x-admin-layout>
