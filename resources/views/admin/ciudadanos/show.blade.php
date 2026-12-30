@use('App\Enums\UserPermission')

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.ciudadanos.index', $ciudadano ? [] : ['cuenta' => 'sin']) }}"
                   class="text-sm text-gray-500 hover:text-gray-800 transition">
                    ← Volver a Ciudadanos
                </a>
                <h2 class="mt-1 font-semibold text-xl text-gray-800 leading-tight">
                    {{ $persona?->nombre_completo ?? $ciudadano?->email ?? 'DNI '.$persona->dni }}
                </h2>
                <p class="mt-0.5 text-sm text-gray-600">
                    Perfil del ciudadano y sus inscripciones
                </p>
            </div>

            @if ($persona && $convocatoriaVigente && $inscripciones->where('convocatoria_id', $convocatoriaVigente->id)->isEmpty())
                @can(UserPermission::CargarPresenciales->value)
                    <a href="{{ route('admin.inscripciones.presencial.pasos.crear', ['persona' => $persona->id]) }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Crear inscripción
                    </a>
                @endcan
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">

            <x-admin.avisos />

            @if ($persona)
                <section class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-semibold text-gray-900">Información personal</h3>
                        @can(UserPermission::CargarPresenciales->value)
                            <a href="{{ route('admin.personas.edit', $persona) }}"
                               class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-800 transition hover:bg-gray-50">Editar datos</a>
                        @endcan
                    </div>
                    <x-admin.ficha-persona :persona="$persona" />
                </section>

                <x-admin.cuenta-web :persona="$persona" />
            @else
                <p class="rounded-lg bg-white p-6 text-sm text-gray-600 shadow-sm">La cuenta {{ $ciudadano->email }} no tiene datos personales cargados.</p>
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

                        @if ($persona && $convocatoriaVigente)
                            @can(UserPermission::CargarPresenciales->value)
                                <a href="{{ route('admin.inscripciones.presencial.pasos.crear', ['persona' => $persona->id]) }}"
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

            @can(UserPermission::RevisarInscripciones->value)
                <section class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-red-200 bg-white p-6">
                    <p class="max-w-xl text-sm text-gray-600">Solo se puede eliminar si no tiene inscripciones o si están todas rechazadas, y si no figura en la inscripción de otra persona.</p>
                    <x-admin.eliminar :action="$ciudadano ? route('admin.ciudadanos.destroy', $ciudadano) : route('admin.personas.destroy', $persona)"
                                      boton="Eliminar ciudadano" titulo="¿Eliminar a {{ $persona?->nombre_completo ?? $ciudadano?->email ?? 'DNI '.$persona->dni }}?">
                        <p>Se borran sus datos, su cuenta web y sus inscripciones rechazadas, con los documentos. <strong>No se puede deshacer.</strong></p>
                    </x-admin.eliminar>
                </section>
            @endcan
        </div>
    </div>
</x-app-layout>
