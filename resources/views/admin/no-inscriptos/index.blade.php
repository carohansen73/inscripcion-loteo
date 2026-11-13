{{--
    No inscriptos: alumnos que se registraron y verificaron su email pero todavía no pidieron ninguna beca en
    la convocatoria actual. Sirve para saber a quién avisarle que falta inscribirse.
    Dónde tocar: columnas y buscador acá; la consulta en App\Services\NoInscriptosService.
--}}
<x-admin-layout titulo="No inscriptos">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Alumnos que se registraron y verificaron su email pero todavía no pidieron ninguna beca en la convocatoria vigente.
    </p>

    <form method="GET" action="{{ route('admin.no-inscriptos') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[1fr_auto]">
        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100" placeholder="DNI o email" />
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Filtrar</x-ui.button>
            @if ($filtros !== [])
                <a href="{{ route('admin.no-inscriptos') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Alumnos registrados que todavía no se inscribieron</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">DNI</th>
                    <th scope="col" class="px-4 py-3 font-medium">Nombre</th>
                    <th scope="col" class="px-4 py-3 font-medium">Email</th>
                    <th scope="col" class="px-4 py-3 font-medium">Se registró el</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($filas as $usuario)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $usuario->person->document_number }}</td>
                        <td class="px-4 py-3">{{ $usuario->person->full_name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $usuario->email }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $usuario->created_at->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'No hay alumnos sin inscribirse.' : 'No hay alumnos que coincidan con la búsqueda.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $filas->links() }}</div>
</x-admin-layout>
