{{--
    Permisos de un usuario: lo que ya trae su rol (se ve tildado y no se puede sacar acá) y los permisos extra que el
    superadmin le puede dar a un administrador, uno por uno. Los extra se suman a los del rol; para sacar uno del rol hay
    que cambiarle el rol. Los que tocan el CBU se marcan aparte.
    Dónde tocar: los nombres y descripciones, en App\Enums\UserPermission; las reglas, en App\Services\GestionDeUsuariosService.
--}}
<x-admin-layout titulo="Permisos">
    <p class="mb-1 text-sm text-slate-500">
        <a href="{{ route('admin.usuarios.index', ['buscar' => $usuario->email]) }}" class="font-medium text-brand-strong hover:underline">← Volver a Usuarios</a>
    </p>

    <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm">
        <p class="text-base font-semibold text-slate-800">{{ $usuario->display_name }}</p>
        <p class="text-sm text-slate-500">{{ $usuario->email }} · <x-ui.badge tone="brand">{{ $rol?->label() ?? 'Sin rol' }}</x-ui.badge></p>
    </div>

    @if (! $sePuedeEditar)
        <p class="max-w-3xl rounded-2xl bg-white p-6 text-sm text-slate-600 shadow-sm">
            @if ($rol === \App\Enums\UserRole::Superadmin)
                Un superadmin ya tiene todos los permisos. Si querés que tenga menos, cambiale el rol a administrador desde el listado.
            @else
                Los permisos sueltos se dan solo a administradores. Primero hay que cambiarle el rol desde el listado.
            @endif
        </p>
    @else
        <form method="POST" action="{{ route('admin.usuarios.permisos.guardar', $usuario) }}" class="max-w-3xl space-y-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <p role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
            @endif

            <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="del-rol">
                <h2 id="del-rol" class="mb-1 text-base font-semibold text-slate-800">Los que trae su rol</h2>
                <p class="mb-4 text-sm text-slate-500">Los tiene todo {{ strtolower($rol->label()) }}. No se pueden sacar desde acá.</p>

                <ul class="space-y-3">
                    @foreach ($delRol as $permiso)
                        <li class="flex items-start gap-3">
                            <input type="checkbox" checked disabled class="mt-1 h-4 w-4 rounded border-slate-300" aria-describedby="rol-{{ $permiso->value }}">
                            <div id="rol-{{ $permiso->value }}">
                                <p class="text-sm font-medium text-slate-700">{{ $permiso->label() }}</p>
                                <p class="text-xs text-slate-500">{{ $permiso->descripcion() }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="extra">
                <h2 id="extra" class="mb-1 text-base font-semibold text-slate-800">Permisos extra</h2>
                <p class="mb-4 text-sm text-slate-500">Tildá los que quieras darle además de los de su rol. Al destildar uno, se le saca.</p>

                <ul class="space-y-4">
                    @foreach ($asignables as $permiso)
                        @continue(in_array($permiso, $delRol, true))
                        <li class="flex items-start gap-3">
                            <input type="checkbox" id="permiso-{{ $permiso->value }}" name="permisos[]" value="{{ $permiso->value }}"
                                   @checked(in_array($permiso, $extra, true))
                                   class="mt-1 h-4 w-4 rounded border-slate-300 text-brand-strong focus:ring-brand">
                            <label for="permiso-{{ $permiso->value }}">
                                <span class="block text-sm font-medium text-slate-800">
                                    {{ $permiso->label() }}
                                    @if ($permiso->esSensible())
                                        <x-ui.badge tone="accent" class="ml-1">Datos de cobro</x-ui.badge>
                                    @endif
                                </span>
                                <span class="block text-xs text-slate-500">{{ $permiso->descripcion() }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </section>

            <p class="rounded-2xl bg-amber-50 p-4 text-sm text-amber-900">
                Los permisos que tocan <strong>datos de cobro</strong> (el CBU) conviene darlos a muy pocas personas: son los que
                deciden a dónde se paga. Cada cambio queda registrado.
            </p>

            <div class="flex items-center gap-2">
                <x-ui.button type="submit">Guardar permisos</x-ui.button>
                <a href="{{ route('admin.usuarios.index', ['buscar' => $usuario->email]) }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
            </div>
        </form>
    @endif
</x-admin-layout>
