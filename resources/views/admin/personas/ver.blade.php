{{--
    Una persona: sus datos de identidad, si tiene cuenta, en qué inscripciones aparece y, si no tiene cuenta, el
    formulario para corregir su nombre, apellido y fecha de nacimiento, y el del DNI (sirve también si tiene cuenta). No se muestran domicilio ni teléfono: no hacen
    falta para atender un reclamo. Cada corrección queda en la auditoría.
    Dónde tocar: qué se puede corregir en App\Services\GestionDePersonasService (CAMPOS_CORREGIBLES) y UpdatePersonRequest.
--}}
@php
    $campo = 'mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm';
@endphp

<x-admin-layout :titulo="$persona->full_name ?? 'Persona con DNI '.$persona->document_number">
    <a href="{{ route('admin.personas.index', ['buscar' => $persona->document_number]) }}" class="mb-4 inline-block text-sm font-medium text-brand-strong hover:underline">← Volver al buscador</a>

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="titulo-datos">
        <h2 id="titulo-datos" class="text-lg font-semibold text-slate-800">Datos de la persona <span class="text-sm font-normal text-slate-500">(n.º {{ $persona->id }})</span></h2>

        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">DNI</dt>
                <dd class="mt-1 text-slate-800">{{ $persona->document_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Nombre</dt>
                <dd class="mt-1 text-slate-800">{{ $persona->full_name ?? 'Sin nombre cargado' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Fecha de nacimiento</dt>
                <dd class="mt-1 text-slate-800">{{ $persona->birth_date?->format('d/m/Y') ?? 'Sin fecha cargada' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Cuenta</dt>
                <dd class="mt-1 text-slate-800">
                    @if ($persona->user)
                        @php($rol = $persona->user->rolDeAdministracion())
                        <x-ui.badge :tone="$rol ? 'accent' : 'brand'">{{ $rol?->label() ?? 'Usuario' }}</x-ui.badge>
                        {{ $persona->user->email }}
                        @can(\App\Enums\UserPermission::GestionarUsuarios->value)
                            · <a href="{{ route('admin.usuarios.index', ['buscar' => $persona->user->email]) }}" class="text-brand-strong underline">ver en Usuarios</a>
                        @endcan
                    @else
                        Sin cuenta
                    @endif
                    @if ($persona->trashed())
                        <x-ui.badge tone="neutral">Dada de baja</x-ui.badge>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Revisá los datos: {{ $errors->first() }}</p>
    @endif

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="titulo-corregir">
        <h2 id="titulo-corregir" class="text-lg font-semibold text-slate-800">Corregir nombre y fecha de nacimiento</h2>

        @if ($sePuedeCorregir)
            <p class="mt-1 text-sm text-slate-600">
                Esta persona no tiene cuenta: la cargó un alumno como familiar. Si la fecha que figura no es la correcta, no va a poder
                registrarse con su DNI. Corregila acá (confirmá antes con quien llama). Queda anotado en la auditoría.
            </p>

            <form method="POST" action="{{ route('admin.personas.actualizar', $persona) }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                @csrf
                @method('PUT')

                <div>
                    <label for="first_name" class="block text-sm font-medium text-slate-700">Nombre</label>
                    <input id="first_name" name="first_name" type="text" maxlength="100" required value="{{ old('first_name', $persona->first_name) }}" class="{{ $campo }}">
                    @error('first_name')
                        <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="last_name" class="block text-sm font-medium text-slate-700">Apellido</label>
                    <input id="last_name" name="last_name" type="text" maxlength="100" required value="{{ old('last_name', $persona->last_name) }}" class="{{ $campo }}">
                    @error('last_name')
                        <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="birth_date" class="block text-sm font-medium text-slate-700">Fecha de nacimiento</label>
                    <input id="birth_date" name="birth_date" type="date" required value="{{ old('birth_date', $persona->birth_date?->format('Y-m-d')) }}" class="{{ $campo }}">
                    @error('birth_date')
                        <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-3">
                    <x-ui.button type="submit">Guardar</x-ui.button>
                </div>
            </form>
        @else
            <p class="mt-1 text-sm text-slate-600">
                Esta persona tiene cuenta propia: sus datos son suyos y los cambia ella desde "Tus datos". Desde acá no se corrigen.
            </p>
        @endif
    </section>

    @if ($sePuedeCambiarElDni)
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="titulo-dni">
        <h2 id="titulo-dni" class="text-lg font-semibold text-slate-800">Corregir el DNI</h2>
        <p class="mt-1 text-sm text-slate-600">
            Para un DNI mal escrito. Confirmalo con la persona (por ejemplo, con la foto de su DNI) antes de cambiarlo.
            Los familiares y las inscripciones siguen vinculados a esta persona. @if ($persona->cuil) <strong>Escribí también el CUIL</strong>: lleva el DNI adentro y tiene que coincidir con el DNI nuevo. @endif
            @if ($persona->user) Tiene cuenta: sigue ingresando con su email. @endif
            Queda anotado en la auditoría.
        </p>

        <form method="POST" action="{{ route('admin.personas.dni', $persona) }}" class="mt-4 flex flex-wrap items-start gap-4">
            @csrf
            @method('PUT')

            <div>
                <label for="dni" class="block text-sm font-medium text-slate-700">DNI nuevo</label>
                <input id="dni" name="dni" type="text" inputmode="numeric" maxlength="10" required value="{{ old('dni', $persona->document_number) }}" class="{{ $campo }}">
                @error('dni')
                    <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="cuil" class="block text-sm font-medium text-slate-700">CUIL nuevo{{ $persona->cuil ? '' : ' (opcional)' }}</label>
                <input id="cuil" name="cuil" type="text" inputmode="numeric" maxlength="13" @required($persona->cuil) value="{{ old('cuil') }}" placeholder="11 números" class="{{ $campo }}">
                @error('cuil')
                    <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-6">
                <x-ui.button type="submit">Cambiar DNI</x-ui.button>
            </div>
        </form>
    </section>
    @else
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="titulo-dni">
            <h2 id="titulo-dni" class="text-lg font-semibold text-slate-800">Corregir el DNI</h2>
            <p class="mt-1 text-sm text-slate-600">Es una cuenta de administración: su DNI solo lo cambia un superadmin.</p>
        </section>
    @endif

    <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="titulo-apariciones">
        <h2 id="titulo-apariciones" class="text-lg font-semibold text-slate-800">Dónde aparece</h2>

        @if ($apariciones->isEmpty())
            <p class="mt-2 text-sm text-slate-500">No aparece en ninguna inscripción.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Inscripciones donde aparece la persona</caption>
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-3 py-2 font-medium">Inscripción</th>
                            <th scope="col" class="px-3 py-2 font-medium">Año</th>
                            <th scope="col" class="px-3 py-2 font-medium">Como</th>
                            <th scope="col" class="px-3 py-2 font-medium">Alumno</th>
                            <th scope="col" class="px-3 py-2 font-medium">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($apariciones as $aparicion)
                            <tr>
                                <td class="whitespace-nowrap px-3 py-2">
                                    @if ($aparicion['inscripcion'])
                                        <a href="{{ route('admin.inscripciones.ver', $aparicion['inscripcion']) }}" class="text-brand-strong underline">{{ $aparicion['referencia'] }}</a>
                                    @else
                                        {{ $aparicion['referencia'] }}
                                    @endif
                                </td>
                                <td class="px-3 py-2">{{ $aparicion['anio'] }}</td>
                                <td class="px-3 py-2">{{ $aparicion['como'] }}</td>
                                <td class="px-3 py-2">{{ $aparicion['alumno'] ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $aparicion['enviada'] ? 'Enviada' : 'Borrador' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-slate-500">El nombre del alumno y el enlace a la inscripción se ven solo con el permiso de ver inscripciones, y solo en las ya enviadas.</p>
        @endif
    </section>
</x-admin-layout>
