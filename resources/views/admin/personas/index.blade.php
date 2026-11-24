{{--
    Personas: buscador de cualquier persona cargada en el sistema, también los familiares que no tienen cuenta (madre,
    padre, hijos). Sirve para atender un reclamo: por ejemplo, alguien que no puede registrarse porque su fecha de
    nacimiento no coincide con la que otro alumno cargó de él. Sin texto no se lista a nadie.
    Dónde tocar: las columnas acá; la consulta y las reglas en App\Services\GestionDePersonasService.
--}}
<x-admin-layout titulo="Personas">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Buscá por <strong>DNI</strong>, CUIL, nombre o apellido a cualquier persona cargada, también a los familiares que no tienen
        cuenta (madre, padre, hijos). Vas a ver si tiene cuenta, en qué inscripciones aparece y qué fecha de nacimiento figura.
        Si se cargó mal, la podés corregir (solo a quien no tiene cuenta).
    </p>

    <form method="GET" action="{{ route('admin.personas.index') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[1fr_auto]">
        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$texto ?? ''" maxlength="100" placeholder="DNI, CUIL, nombre o apellido" autofocus autocomplete="off" />
            @error('buscar')
                <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Buscar</x-ui.button>
            @if ($texto !== null)
                <a href="{{ route('admin.personas.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($personas === null)
        <p class="rounded-2xl bg-white px-4 py-10 text-center text-sm text-slate-500 shadow-sm">Escribí un DNI o un nombre para buscar.</p>
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
            <table class="min-w-full text-left text-sm">
                <caption class="sr-only">Personas encontradas</caption>
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Persona</th>
                        <th scope="col" class="px-4 py-3 font-medium">DNI</th>
                        <th scope="col" class="px-4 py-3 font-medium">Cuenta</th>
                        <th scope="col" class="px-4 py-3 font-medium">Aparece</th>
                        <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($personas as $persona)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-800">
                                {{ $persona->full_name ?? 'Sin nombre cargado' }}
                                @if ($persona->trashed())
                                    <x-ui.badge tone="neutral">Dada de baja</x-ui.badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $persona->document_number }}</td>
                            <td class="px-4 py-3">
                                @if ($persona->user)
                                    {{-- Con cuenta se muestra el rol (así no se confunden las de administración con las de los alumnos). --}}
                                    @php($rol = $persona->user->rolDeAdministracion())
                                    <x-ui.badge :tone="$rol ? 'accent' : 'brand'">{{ $rol?->label() ?? 'Usuario' }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">Sin cuenta</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $persona->inscripciones_como_alumno }} como alumno · {{ $persona->inscripciones_como_familiar }} como familiar
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.personas.ver', $persona) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-strong ring-1 ring-brand/30 hover:bg-brand/10">
                                    Ver<span class="sr-only"> a {{ $persona->full_name ?? 'la persona con DNI '.$persona->document_number }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">No encontramos a nadie con ese dato.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $personas->links() }}</div>
    @endif
</x-admin-layout>
