{{--
    Registrar administrador: el superadmin carga los datos de la persona y el sistema le manda un mail con un enlace
    para que elija su propia clave (nadie le inventa una clave a otro). La cuenta queda con el email verificado.
    Si la persona ya tiene cuenta (por ejemplo, un alumno), no se registra de nuevo: se le cambia el rol desde el listado.
    Dónde tocar: campos acá y en App\Http\Requests\Admin\StoreUserRequest; qué se hace al guardar, en App\Services\GestionDeUsuariosService.
--}}
<x-admin-layout titulo="Registrar administrador">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Cargá los datos de la persona. Le llega un mail con un enlace para <strong>elegir su propia clave</strong>; el enlace dura
        60 minutos y, si vence, puede usar "Olvidé mi contraseña" en el ingreso. Si ya tiene cuenta (por ejemplo, como alumno),
        no la registres de nuevo: buscala en <a href="{{ route('admin.usuarios.index') }}" class="font-medium text-brand-strong hover:underline">Usuarios</a> y cambiale el rol.
        Un administrador <strong>no puede tener inscripciones</strong>: quien ya se inscribió a una beca necesita una cuenta aparte.
    </p>

    <form method="POST" action="{{ route('admin.usuarios.guardar') }}" class="max-w-2xl space-y-4 rounded-2xl bg-white p-6 shadow-sm">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                <x-ui.input id="nombre" name="nombre" :value="old('nombre')" maxlength="100" required autocomplete="off" />
                @error('nombre') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="apellido" class="mb-1 block text-sm font-medium text-slate-700">Apellido</label>
                <x-ui.input id="apellido" name="apellido" :value="old('apellido')" maxlength="100" required autocomplete="off" />
                @error('apellido') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="dni" class="mb-1 block text-sm font-medium text-slate-700">DNI</label>
            <x-ui.input id="dni" name="dni" :value="old('dni')" inputmode="numeric" maxlength="10" placeholder="Solo números" required autocomplete="off" />
            @error('dni') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
            <x-ui.input id="email" name="email" type="email" :value="old('email')" maxlength="255" required autocomplete="off" />
            <p class="mt-1 text-xs text-slate-500">Con este email va a entrar. Revisalo bien: ahí le llega el enlace.</p>
            @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="rol" class="mb-1 block text-sm font-medium text-slate-700">Rol</label>
            <x-ui.select id="rol" name="rol">
                @foreach ($roles as $rol)
                    <option value="{{ $rol->value }}" @selected(old('rol', 'admin') === $rol->value)>{{ $rol->label() }}</option>
                @endforeach
            </x-ui.select>
            <p class="mt-1 text-xs text-slate-500">El administrador ve las inscripciones y las revisa; no ve ni carga cuentas de cobro. El superadmin además gestiona usuarios y trae todos los permisos.</p>
            @error('rol') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2 pt-2">
            <x-ui.button type="submit">Registrar y enviar enlace</x-ui.button>
            <a href="{{ route('admin.usuarios.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
        </div>
    </form>
</x-admin-layout>
