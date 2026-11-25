{{--
    Usuarios: el equipo del panel (administradores y superadmins) y, con el buscador, cualquier usuario (también los
    alumnos), para darle un rol a quien ya tiene cuenta. Desde acá se cambia el rol y se habilita o deshabilita una cuenta.
    Nadie puede cambiar su propia cuenta ni dejar al sistema sin superadmin: el motivo se muestra en lugar del botón.
    Dónde tocar: columnas y filtros acá; las reglas y la consulta en App\Services\GestionDeUsuariosService.
--}}
<x-admin-layout titulo="Usuarios">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-sm text-slate-600">
            Por defecto se ve solo el equipo (administradores y superadmins). Para darle un rol a alguien que ya tiene cuenta
            (por ejemplo, un alumno), buscalo por email, DNI o nombre. <strong>Quien tiene inscripciones no puede ser administrador</strong>
            (podría aprobarse a sí mismo): necesita una cuenta aparte. Cada rol trae sus permisos; a un administrador se le pueden dar
            permisos extra (por ejemplo, ver el CBU) desde el botón <strong>Permisos</strong> de su fila.
        </p>
        <a href="{{ route('admin.usuarios.nuevo') }}" class="rounded-xl bg-brand-strong px-4 py-3 text-sm font-medium text-white hover:opacity-90">Registrar administrador</a>
    </div>

    <form method="GET" action="{{ route('admin.usuarios.index') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[2fr_1fr_auto]">
        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100" placeholder="Email, DNI, nombre o apellido" />
        </div>

        <div>
            <label for="rol" class="mb-1 block text-xs font-medium text-slate-600">Rol</label>
            <x-ui.select id="rol" name="rol">
                <option value="">Equipo (o todos, si busco)</option>
                @foreach ($roles as $rol)
                    <option value="{{ $rol->value }}" @selected(($filtros['rol'] ?? null) === $rol->value)>{{ $rol->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Filtrar</x-ui.button>
            @if ($filtros !== [])
                <a href="{{ route('admin.usuarios.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Usuarios del sistema</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Persona</th>
                    <th scope="col" class="px-4 py-3 font-medium">DNI</th>
                    <th scope="col" class="px-4 py-3 font-medium">Rol</th>
                    <th scope="col" class="px-4 py-3 font-medium">Estado</th>
                    <th scope="col" class="px-4 py-3 font-medium">Último ingreso</th>
                    <th scope="col" class="px-4 py-3 font-medium">Cambiar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($usuarios as $usuario)
                    @php
                        $rolActual = $servicio->rolDe($usuario);
                        $bloqueo = $servicio->motivoDeBloqueo($yo, $usuario);
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{{ $usuario->person?->full_name ?? 'Sin nombre cargado' }}@if ($yo->is($usuario)) <span class="text-xs font-normal text-slate-500">(vos)</span>@endif</p>
                            <p class="text-xs text-slate-500">{{ $usuario->email }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $usuario->person?->document_number ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <x-ui.badge :tone="$rolActual === \App\Enums\UserRole::Member ? 'neutral' : 'brand'">{{ $rolActual?->label() ?? 'Sin rol' }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-3">
                            <span class="flex flex-wrap gap-1">
                                @if ($usuario->isDisabled())
                                    <x-ui.badge tone="accent">Deshabilitada</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">Habilitada</x-ui.badge>
                                @endif
                                @if ($usuario->tiene_inscripciones)
                                    <x-ui.badge tone="neutral">Tiene inscripciones</x-ui.badge>
                                @endif
                                @if ($rolActual === \App\Enums\UserRole::Admin && count($servicio->permisosExtra($usuario)) > 0)
                                    <x-ui.badge tone="accent">Permisos extra: {{ count($servicio->permisosExtra($usuario)) }}</x-ui.badge>
                                @endif
                                @if ($usuario->email_verified_at === null)
                                    <x-ui.badge tone="neutral">Email sin verificar</x-ui.badge>
                                @endif
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $usuario->last_login_at?->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                        <td class="px-4 py-3">
                            @if ($bloqueo !== null)
                                <p class="max-w-xs text-xs text-slate-500">{{ $bloqueo }}</p>
                            @else
                                @php
                                    // Quien tiene inscripciones no puede ser administrador: solo se le ofrece volver a alumno.
                                    $rolesOfrecidos = $usuario->tiene_inscripciones ? [\App\Enums\UserRole::Member] : $roles;
                                @endphp
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($usuario->tiene_inscripciones && $rolActual === \App\Enums\UserRole::Member)
                                        <p class="max-w-xs text-xs text-slate-500">Tiene inscripciones: no puede ser administrador.</p>
                                    @else
                                    <button type="button" x-data x-on:click="$dispatch('open-modal', 'cambiar-rol-{{ $usuario->id }}')"
                                            class="rounded-lg bg-brand-strong px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90">
                                        Cambiar rol<span class="sr-only"> de {{ $usuario->display_name }}</span>
                                    </button>

                                    {{-- El cambio de rol se hace en un modal: ahí caben el selector y, si falta, el nombre y el apellido. --}}
                                    <x-modal name="cambiar-rol-{{ $usuario->id }}" maxWidth="md" focusable>
                                        <form method="POST" action="{{ route('admin.usuarios.rol', $usuario) }}" class="p-6">
                                            @csrf
                                            @method('PATCH')
                                            <h2 class="text-lg font-semibold text-slate-800">Cambiar el rol</h2>
                                            <p class="mt-1 text-sm text-slate-600">
                                                {{ $usuario->display_name }} · {{ $usuario->email }}<br>
                                                Rol actual: <strong>{{ $rolActual?->label() ?? 'Sin rol' }}</strong>. Al cambiarlo cambian los permisos que tiene en el sistema.
                                            </p>

                                            <div class="mt-4">
                                                <label for="rol-{{ $usuario->id }}" class="mb-1 block text-xs font-medium text-slate-600">Rol nuevo</label>
                                                <x-ui.select id="rol-{{ $usuario->id }}" name="rol">
                                                    @foreach ($rolesOfrecidos as $rol)
                                                        <option value="{{ $rol->value }}" @selected($rolActual === $rol)>{{ $rol->label() }}</option>
                                                    @endforeach
                                                </x-ui.select>
                                            </div>

                                            @if ($servicio->faltaElNombre($usuario))
                                                {{-- Quien administra necesita nombre y apellido: si no los cargó, se completan acá. Solo se usan si el rol nuevo no es alumno. --}}
                                                <p class="mt-4 text-xs text-slate-500">Esta cuenta no tiene nombre cargado. Si el rol nuevo es de administración, completalo.</p>
                                                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                                    <div>
                                                        <label for="nombre-{{ $usuario->id }}" class="mb-1 block text-xs font-medium text-slate-600">Nombre</label>
                                                        <x-ui.input id="nombre-{{ $usuario->id }}" name="nombre" maxlength="100" autocomplete="off" />
                                                    </div>
                                                    <div>
                                                        <label for="apellido-{{ $usuario->id }}" class="mb-1 block text-xs font-medium text-slate-600">Apellido</label>
                                                        <x-ui.input id="apellido-{{ $usuario->id }}" name="apellido" maxlength="100" autocomplete="off" />
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="mt-6 flex justify-end gap-2">
                                                <button type="button" x-on:click="$dispatch('close-modal', 'cambiar-rol-{{ $usuario->id }}')"
                                                        class="rounded-xl px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</button>
                                                <button type="submit" class="rounded-xl bg-brand-strong px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Cambiar rol</button>
                                            </div>
                                        </form>
                                    </x-modal>
                                    @endif

                                    @if ($rolActual === \App\Enums\UserRole::Admin)
                                        <a href="{{ route('admin.usuarios.permisos', $usuario) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-strong ring-1 ring-brand/30 hover:bg-brand/10">
                                            Permisos<span class="sr-only"> de {{ $usuario->display_name }}</span>
                                        </a>
                                    @endif

                                    @if ($servicio->puedeReenviarEnlace($usuario))
                                        {{-- Todavía no entró: si el mail no le llegó o el enlace se venció, se le manda otro. --}}
                                        <form method="POST" action="{{ route('admin.usuarios.reenviar-enlace', $usuario) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-strong ring-1 ring-brand/30 hover:bg-brand/10">
                                                Reenviar enlace<span class="sr-only"> de clave a {{ $usuario->display_name }}</span>
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route($usuario->isDisabled() ? 'admin.usuarios.habilitar' : 'admin.usuarios.deshabilitar', $usuario) }}"
                                          onsubmit="return confirm('{{ $usuario->isDisabled() ? '¿Habilitar esta cuenta?' : '¿Deshabilitar esta cuenta? No va a poder entrar.' }}')">
                                        @csrf
                                        <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-300 hover:bg-slate-100">
                                            {{ $usuario->isDisabled() ? 'Habilitar' : 'Deshabilitar' }}<span class="sr-only"> a {{ $usuario->display_name }}</span>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'Todavía no hay administradores.' : 'No hay usuarios que coincidan con la búsqueda.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $usuarios->links() }}</div>
</x-admin-layout>
