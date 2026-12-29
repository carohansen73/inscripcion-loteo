@use('App\Enums\UserPermission')

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.ciudadanos.index') }}"
                   class="text-sm text-gray-500 hover:text-gray-800 transition">
                    ← Volver a Ciudadanos
                </a>
                <h2 class="mt-1 font-semibold text-xl text-gray-800 leading-tight">
                    {{ $persona?->nombre_completo ?? ($ciudadano->name ?: $ciudadano->email) }}
                </h2>
                <p class="mt-0.5 text-sm text-gray-600">
                    Perfil del ciudadano y sus inscripciones
                </p>
            </div>

            @if ($convocatoriaVigente && $inscripciones->isEmpty())
                @can(UserPermission::CargarPresenciales->value)
                    <a href="{{ route('admin.inscripciones.presencial.create', ['email' => $ciudadano->email, 'usuario_id' => $ciudadano->id]) }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Crear inscripción
                    </a>
                @endcan
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">

            {{-- Datos de cuenta --}}
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-base font-semibold text-gray-900 mb-4">Datos de la cuenta</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500">Email</dt>
                        <dd class="font-medium text-gray-900">{{ $ciudadano->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Verificación</dt>
                        <dd class="mt-0.5">
                            @if ($ciudadano->email_verified_at)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Verificado ({{ $ciudadano->email_verified_at->format('d/m/Y') }})
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                    Pendiente
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Fecha de registro</dt>
                        <dd class="font-medium text-gray-900">{{ $ciudadano->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Datos personales (si tiene inscripción cargada) --}}
            @if ($persona)
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-base font-semibold text-gray-900 mb-4">Información personal</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Apellido y nombre</dt>
                            <dd class="font-medium text-gray-900">{{ $persona->nombre_completo }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">DNI</dt>
                            <dd class="font-medium text-gray-900">{{ $persona->dni ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">CUIL</dt>
                            <dd class="font-medium text-gray-900">{{ $persona->cuil ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Teléfono</dt>
                            <dd class="font-medium text-gray-900">{{ $persona->telefono ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Localidad</dt>
                            <dd class="font-medium text-gray-900">{{ $persona->localidad ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Dirección</dt>
                            <dd class="font-medium text-gray-900">
                                {{ trim(($persona->calle ?? '').' '.($persona->numero ?? '')) ?: '—' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            @endif

            {{-- Inscripciones relacionadas --}}
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-base font-semibold text-gray-900">Inscripciones relacionadas</h3>
                </div>

                @if ($inscripciones->isEmpty())
                    <div class="px-6 py-8 text-center space-y-3">
                        <p class="text-sm text-gray-500">
                            Este ciudadano todavía no tiene inscripciones registradas.
                        </p>

                        @if ($convocatoriaVigente)
                            @can(UserPermission::CargarPresenciales->value)
                                <a href="{{ route('admin.inscripciones.presencial.create', ['email' => $ciudadano->email, 'usuario_id' => $ciudadano->id]) }}"
                                   class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                                    Crear inscripción
                                </a>
                            @endcan
                        @endif
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">N° Inscripción</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">N° Sorteo</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Convocatoria</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($inscripciones as $inscripcion)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            #{{ $inscripcion->id }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $inscripcion->numero_sorteo ?? 'Sin asignar' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $inscripcion->convocatoria?->nombre ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                {{ $inscripcion->estado->etiqueta() }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                            <a href="{{ route('admin.inscripciones.show', $inscripcion) }}"
                                               class="inline-flex items-center px-3 py-1.5 bg-gray-900 text-white text-xs font-medium rounded-lg hover:bg-gray-800 transition">
                                                Ver inscripción
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
<form id="form-liberar-numero"
      action="{{ route('admin.inscripciones.liberar-numero', $inscripcion) }}"
      method="POST"
      class="inline">
    @csrf

    <button type="button"
            onclick="document.getElementById('modal-liberar-numero').showModal()"
            class="inline-flex items-center gap-2 rounded-lg bg-amber-100 px-3.5 py-2 text-sm font-medium text-amber-900 hover:bg-amber-200 transition">
        Liberar número
    </button>
</form>

<dialog id="modal-liberar-numero"
        class="m-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-xs">
    <div class="p-6">
        <div class="flex items-start gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 font-semibold">
                !
            </div>
            <div>
                <h3 class="text-base font-semibold text-slate-900">
                    Liberar N.° de sorteo {{ $inscripcion->numero_sorteo ?? 1 }}
                </h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                    El número quedará disponible para reasignar a otra inscripción. Esta acción se registrará en el panel.
                </p>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-2.5">
            <button type="button"
                    onclick="document.getElementById('modal-liberar-numero').close()"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                Cancelar
            </button>

            <button type="submit"
                    form="form-liberar-numero"
                    class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 transition">
                Sí, liberar número
            </button>
        </div>
    </div>
</dialog>
