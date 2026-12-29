
@use('App\Enums\EstadoInscripcion')
@use('App\Enums\UserPermission')

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.inscripciones.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                    ← Volver a Inscripciones
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Inscripción #{{ $inscripcion->id }} — {{ $inscripcion->solicitante?->nombre_completo ?? 'Sin datos' }}
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($inscripcion->numero_sorteo)
                    <span class="px-3 py-1.5 rounded-full text-sm font-semibold bg-green-100 text-green-800">
                        N.° de sorteo: {{ $inscripcion->numero_sorteo }}
                    </span>

                    @if ($inscripcion->estado !== EstadoInscripcion::Aceptada)
                        @can(UserPermission::RevisarInscripciones->value)
                            <form id="form-liberar-numero"
                                  method="POST"
                                  action="{{ route('admin.inscripciones.liberar-numero', $inscripcion) }}">
                                @csrf
                                <button type="button"
                                        onclick="document.getElementById('modal-liberar-numero').showModal()"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 text-xs font-medium hover:bg-amber-100 transition">
                                    Liberar número
                                </button>
                            </form>

                            <dialog id="modal-liberar-numero"
                                    onclick="if (event.target === this) this.close()"
                                    class="m-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-xs">
                                <div class="p-6">
                                    <div class="flex items-start gap-3.5">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 font-semibold">
                                            !
                                        </div>
                                        <div>
                                            <h3 class="text-base font-semibold text-slate-900">
                                                Liberar N.° de sorteo {{ $inscripcion->numero_sorteo }}
                                            </h3>
                                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                                Quedará disponible para reasignar a otra inscripción. Esta acción se registrará en el panel.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mt-6 flex items-center justify-end gap-2.5">
                                        <button type="button"
                                                onclick="document.getElementById('modal-liberar-numero').close()"
                                                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                                            Cancelar
                                        </button>
                                        <button type="button"
                                                onclick="const f = document.getElementById('form-liberar-numero'); this.disabled = true; f.requestSubmit();"
                                                class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-60 transition">
                                            Sí, liberar número
                                        </button>
                                    </div>
                                </div>
                            </dialog>
                        @endcan
                    @endif
                @elseif (in_array($inscripcion->estado, [EstadoInscripcion::Aceptada], true))
                    @can(UserPermission::RevisarInscripciones->value)
                        <form method="POST" action="{{ route('admin.inscripciones.asignar-numero', $inscripcion) }}">
                            @csrf
                            <button type="submit"
                                    class="px-4 py-2 bg-green-700 text-white text-sm font-medium rounded-lg hover:bg-green-800 transition">
                                {{ $inscripcion->numero_asignado_at ? 'Volver a asignar número' : 'Asignar número de sorteo' }}
                            </button>
                        </form>
                    @endcan
                @endif

                @can(UserPermission::ExportarListados->value)
                    <a href="{{ route('admin.inscripciones.pdf', $inscripcion) }}"
                       class="px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Descargar planilla PDF
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-lg text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @php
                $usuario = $inscripcion->solicitante?->usuario;
            @endphp

            <div class="p-6 bg-white shadow-sm rounded-lg">
                <h3 class="font-semibold text-gray-900">Perfil y registro en el sitio</h3>

                @if ($usuario)
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Email de cuenta</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ $usuario->email }}</dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Registrado por primera vez</dt>
                            <dd class="mt-1 font-medium text-gray-900">
                                {{ $usuario->created_at?->format('d/m/Y H:i') ?? 'Sin dato' }} hs
                            </dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Último ingreso al sitio</dt>
                            <dd class="mt-1 font-medium text-gray-900">
                                {{ $usuario->last_login_at ? $usuario->last_login_at->format('d/m/Y H:i').' hs' : 'Sin registro' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Estado de la cuenta</dt>
                            <dd class="mt-1 flex flex-wrap gap-1.5">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $usuario->isDisabled() ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                    {{ $usuario->isDisabled() ? 'Deshabilitada' : 'Activa' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $usuario->email_verified_at ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $usuario->email_verified_at ? 'Email verificado' : 'Sin verificar' }}
                                </span>
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-2 text-sm text-gray-500">
                        Carga presencial sin cuenta web vinculada.
                        Fecha de carga en el sistema: {{ $inscripcion->created_at?->format('d/m/Y H:i') ?? 'Sin dato' }} hs.
                    </p>
                @endif
            </div>

            <form method="POST"
                  action="{{ route('admin.inscripciones.update', $inscripcion) }}"
                  class="p-6 bg-white shadow-sm rounded-lg space-y-6">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Estado</label>
                        <select name="estado" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @foreach ($estados as $estado)
                                <option value="{{ $estado->value }}" @selected($inscripcion->estado === $estado)>
                                    {{ $estado->etiqueta() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Canal</label>
                        <p class="mt-2 text-sm text-gray-800 uppercase">{{ $inscripcion->canal?->value }}</p>
                    </div>

                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="revisar_duplicado" value="1"
                                   @checked($inscripcion->revisar_duplicado)
                                   class="rounded border-gray-300">
                            Marcar para revisar duplicado
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-200 pt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nombre</label>
                        <input type="text" name="solicitante[nombre]"
                               value="{{ old('solicitante.nombre', $inscripcion->solicitante?->nombre) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Apellido</label>
                        <input type="text" name="solicitante[apellido]"
                               value="{{ old('solicitante.apellido', $inscripcion->solicitante?->apellido) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">DNI</label>
                        <input type="text" name="solicitante[dni]"
                               value="{{ old('solicitante.dni', $inscripcion->solicitante?->dni) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">CUIL</label>
                        <input type="text" name="solicitante[cuil]"
                               value="{{ old('solicitante.cuil', $inscripcion->solicitante?->cuil) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                        <input type="text" name="solicitante[telefono]"
                               value="{{ old('solicitante.telefono', $inscripcion->solicitante?->telefono) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" name="solicitante[email]"
                               value="{{ old('solicitante.email', $inscripcion->solicitante?->email) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Localidad</label>
                        <input type="text" name="solicitante[localidad]"
                               value="{{ old('solicitante.localidad', $inscripcion->solicitante?->localidad) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Calle</label>
                            <input type="text" name="solicitante[calle]"
                                   value="{{ old('solicitante.calle', $inscripcion->solicitante?->calle) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">N.°</label>
                            <input type="text" name="solicitante[numero]"
                                   value="{{ old('solicitante.numero', $inscripcion->solicitante?->numero) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Mensaje / observaciones de la oficina</label>
                    <textarea name="mensaje_oficina" rows="3"
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('mensaje_oficina', $inscripcion->mensaje_oficina) }}</textarea>
                </div>

                @can(UserPermission::RevisarInscripciones->value)
                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-4">
                        <button type="submit"
                                name="estado"
                                value="{{ EstadoInscripcion::Rechazada->value }}"
                                class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition">
                            Rechazar inscripción
                        </button>

                        <button type="submit"
                                name="estado"
                                value="{{ EstadoInscripcion::Incompleta->value }}"
                                class="px-4 py-2 bg-amber-600 text-white text-sm font-medium rounded-lg hover:bg-amber-700 transition">
                            Marcar incompleta
                        </button>

                        <button type="submit"
                                name="estado"
                                value="{{ EstadoInscripcion::Aceptada->value }}"
                                class="px-4 py-2 bg-green-700 text-white text-sm font-medium rounded-lg hover:bg-green-800 transition">
                            Aceptar inscripción
                        </button>

                        <button type="submit"
                                class="px-5 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                            Guardar cambios
                        </button>
                    </div>
                @endcan
            </form>

            <div class="p-6 bg-white shadow-sm rounded-lg space-y-3">
                <h3 class="font-semibold text-gray-900">Documentación cargada</h3>

                @forelse ($inscripcion->documentos as $documento)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-gray-100 text-sm">
                        <div>
                            <p class="font-medium text-gray-800">{{ $documento->nombre_original }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $documento->tamano_kb }} KB
                                @if ($documento->estado)
                                    · Estado: {{ $documento->estado->value }}
                                @endif
                            </p>
                        </div>

                        <a href="{{ route('admin.inscripciones.documentos.descargar', [$inscripcion, $documento]) }}"
                           class="px-3 py-1.5 bg-gray-100 text-gray-800 rounded-md hover:bg-gray-200 transition">
                            Descargar
                        </a>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">
                        Todavía no hay documentos adjuntos en esta inscripción.
                    </p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>

