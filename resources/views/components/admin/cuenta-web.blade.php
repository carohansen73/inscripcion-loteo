{{-- La cuenta web de un ciudadano o, si no tiene, el formulario para creársela. Se usa en su perfil y en la inscripción. --}}
@use('App\Enums\UserPermission')
@props(['persona'])

@php
    $usuario = $persona->usuario;

    // La clave pide 8 caracteres: un DNI de 7 números se sugiere con un 0 adelante.
    $dniComoClave = str_pad((string) $persona->dni, 8, '0', STR_PAD_LEFT);
@endphp

<section class="rounded-lg bg-white p-6 shadow-sm">
    <h3 class="font-semibold text-gray-900">Cuenta web</h3>

    @if ($usuario)
        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div class="min-w-0">
                <dt class="text-gray-500">Email de ingreso</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $usuario->email }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Cuenta creada</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $usuario->created_at?->format('d/m/Y H:i') ?? 'Sin dato' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Último ingreso</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $usuario->last_login_at?->format('d/m/Y H:i') ?? 'Sin registro' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Estado</dt>
                <dd class="mt-1 flex flex-wrap gap-1.5">
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $usuario->isDisabled() ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                        {{ $usuario->isDisabled() ? 'Deshabilitada' : 'Activa' }}
                    </span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $usuario->email_verified_at ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $usuario->email_verified_at ? 'Email verificado' : 'Sin verificar' }}
                    </span>
                </dd>
            </div>
        </dl>
    @else
        <p class="mt-2 text-sm text-gray-600">No tiene cuenta web. Con una cuenta puede entrar al sitio y ver el estado de su inscripción.</p>

        @can(UserPermission::CargarPresenciales->value)
            <form method="POST" action="{{ route('admin.personas.cuenta', $persona) }}" class="mt-4 space-y-4 border-t border-gray-200 pt-4"
                  x-data="{ modo: @js(old('modo', 'enlace')) }">
                @csrf

                <x-ui.field name="email" label="Email para ingresar" required class="max-w-md" hint="Confirmalo con la persona: quien lea ese correo va a poder entrar a la cuenta.">
                    <x-ui.input id="email" name="email" type="email" maxlength="255" required :value="old('email', $persona->email)" />
                </x-ui.field>

                <fieldset class="space-y-2 text-sm text-gray-700">
                    <legend class="mb-1 font-medium">¿Cómo recibe la clave?</legend>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="modo" value="enlace" x-model="modo" @checked(old('modo', 'enlace') === 'enlace') class="border-gray-300 text-brand">
                        Mandarle un mail con un enlace para que elija su clave
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="modo" value="clave" x-model="modo" @checked(old('modo') === 'clave') class="border-gray-300 text-brand">
                        Escribir una clave inicial y dársela en persona
                    </label>
                </fieldset>

                <div x-show="modo === 'clave'" x-cloak>
                    <x-ui.field name="password" label="Clave inicial" required class="max-w-md" hint="Al menos 8 caracteres. Podés poner su DNI; pedile que la cambie cuando entre.">
                        <x-ui.input id="password" name="password" autocomplete="off" :placeholder="'Su DNI: '.$dniComoClave" x-bind:disabled="modo !== 'clave'" />
                    </x-ui.field>
                </div>

                <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800">Crear cuenta web</button>
            </form>
        @endcan
    @endif
</section>
