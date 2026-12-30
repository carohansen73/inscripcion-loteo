@use('App\Enums\EstadoInscripcion')
@use('App\Enums\UserPermission')

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.inicio') }}" class="text-sm text-gray-500 hover:text-gray-700">← Volver a Administración</a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Inscripciones</h2>
                @if ($convocatoriaVigente)
                    <p class="text-sm text-gray-600">Convocatoria: <strong class="text-gray-800">{{ $convocatoriaVigente->nombre }}</strong></p>
                @endif
            </div>

            <div class="ml-auto flex flex-wrap items-center justify-end gap-2">
              {{-- Modal: Exportar listado (CSV) --}}
<div x-data="{
        openExport: false,
        todos: {{ $estadoSeleccionado ? 'false' : 'true' }},
        estados: {{ $estadoSeleccionado ? json_encode([$estadoSeleccionado->value]) : '[]' }}
     }">
    <button type="button"
            @click="openExport = true"
            class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
        Exportar listado (CSV)
    </button>

    <div x-show="openExport"
         x-cloak
         @keydown.escape.window="openExport = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
         role="dialog"
         aria-modal="true">
        <div @click.outside="openExport = false"
             class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl text-left">
            <h3 class="text-lg font-semibold text-gray-900">Exportar listado (CSV)</h3>
            <p class="mt-1 text-sm text-gray-600">Elegí qué estados querés incluir en la descarga.</p>

            <form method="GET"
                  action="{{ route('admin.inscripciones.exportar') }}"
                  @submit="openExport = false"
                  class="mt-4 space-y-3">

                @if ($busqueda !== '')
                    <input type="hidden" name="q" value="{{ $busqueda }}">
                @endif
                @if ($desde !== '')
                    <input type="hidden" name="desde" value="{{ $desde }}">
                @endif
                @if ($hasta !== '')
                    <input type="hidden" name="hasta" value="{{ $hasta }}">
                @endif

                <label class="flex items-center gap-2 text-sm font-medium text-gray-800">
                    <input type="checkbox"
                           name="todos"
                           value="1"
                           x-model="todos"
                           class="rounded border-gray-300 text-gray-900 shadow-sm">
                    Todas las inscripciones
                </label>

                <div class="border-t pt-3 space-y-2" :class="todos ? 'opacity-50 pointer-events-none' : ''">
                    @foreach ($estados as $estado)
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox"
                                   name="estados[]"
                                   value="{{ $estado->value }}"
                                   x-model="estados"
                                   :disabled="todos"
                                   class="rounded border-gray-300 text-gray-900 shadow-sm">
                            {{ $estado->etiqueta() }}
                        </label>
                    @endforeach
                </div>

                @if ($busqueda !== '' || $desde !== '' || $hasta !== '')
                    <p class="text-xs text-gray-500 pt-1">
                        Se aplicarán también los filtros activos de búsqueda y/o fechas.
                    </p>
                @endif

                <div class="flex justify-end gap-2 pt-3">
                    <button type="button"
                            @click="openExport = false"
                            class="px-4 py-2 bg-gray-100 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-200 transition">
                        Cancelar
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Descargar CSV
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

                @can(UserPermission::CargarPresenciales->value)
                    <a href="{{route('admin.inscripciones.presencial.pasos.crear') }}" class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Cargar presencial
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">
            <x-admin.avisos />

            @unless ($convocatoriaVigente)
                <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800">
                    Todavía no hay una convocatoria vigente cargada.
                </div>
            @endunless

            <div class="space-y-4">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.inscripciones.index', array_filter(['q' => $busqueda, 'desde' => $desde, 'hasta' => $hasta])) }}" class="px-3 py-1.5 rounded-full text-sm font-medium border transition {{ $estadoSeleccionado === null ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
                        Todas
                    </a>

                    @foreach ($estados as $estado)
                        <a href="{{ route('admin.inscripciones.index', array_filter(['estado' => $estado->value, 'q' => $busqueda, 'desde' => $desde, 'hasta' => $hasta])) }}" class="px-3 py-1.5 rounded-full text-sm font-medium border transition {{ $estadoSeleccionado === $estado ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
                            {{ $estado->etiqueta() }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.inscripciones.index') }}" class="p-4 bg-white shadow-sm rounded-lg flex flex-wrap items-end gap-3">
                    @if ($estadoSeleccionado)
                        <input type="hidden" name="estado" value="{{ $estadoSeleccionado->value }}">
                    @endif

                    <div class="flex-1 min-w-[220px]">
                        <label class="block text-xs font-medium text-gray-500">Buscar por nombre, DNI o email</label>
                        <input type="text" name="q" value="{{ $busqueda }}" placeholder="Ej: Gómez, 36888999, vecino@..." class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500">Desde</label>
                        <input type="date" name="desde" value="{{ $desde }}" class="mt-1 block rounded-lg border-gray-300 text-sm shadow-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500">Hasta</label>
                        <input type="date" name="hasta" value="{{ $hasta }}" class="mt-1 block rounded-lg border-gray-300 text-sm shadow-sm">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">Filtrar</button>

                        @if ($busqueda !== '' || $desde !== '' || $hasta !== '' || $estadoSeleccionado)
                            <a href="{{ route('admin.inscripciones.index') }}" class="px-3 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition">Limpiar</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Solicitante</th>
                                <th class="px-4 py-3">DNI</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="px-4 py-3">Envío</th>
                                <th class="px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-700">
                            @forelse ($inscripciones as $inscripcion)
                                @php
                                    $badgeClase = match ($inscripcion->estado) {
                                        EstadoInscripcion::Borrador => 'bg-gray-100 text-gray-700',
                                        EstadoInscripcion::EnRevision => 'bg-blue-100 text-blue-800',
                                        EstadoInscripcion::Incompleta => 'bg-amber-100 text-amber-800',
                                        EstadoInscripcion::Aceptada => 'bg-green-100 text-green-800',
                                        EstadoInscripcion::Rechazada => 'bg-red-100 text-red-800',
                                    };
                                    $usuario = $inscripcion->solicitante?->usuario;
                                @endphp

                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-gray-500">{{ $inscripcion->id }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('admin.inscripciones.show', $inscripcion) }}" class="font-medium text-gray-900 hover:underline">
                                            {{ $inscripcion->solicitante?->nombre_completo ?? 'Sin datos cargados' }}
                                        </a>
                                        @if ($inscripcion->solicitante?->email ?? $usuario?->email)
                                            <div class="text-xs text-gray-500">{{ $inscripcion->solicitante?->email ?? $usuario?->email }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">{{ $inscripcion->solicitante?->dni ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeClase }}">{{ $inscripcion->estado->etiqueta() }}</span>
                                        @if ($inscripcion->revisar_duplicado)
                                            <span class="ml-1 inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Revisar duplicado</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-500">{{ $inscripcion->fecha_envio?->format('d/m/Y H:i') ?? 'Sin enviar' }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                        <a href="{{ route('admin.inscripciones.show', $inscripcion) }}" class="px-2.5 py-1 bg-gray-900 text-white text-xs font-medium rounded-md hover:bg-gray-800 transition">
                                            Ver detalle y perfil
                                        </a>
                                        @can(UserPermission::ExportarListados->value)
                                            <a href="{{ route('admin.inscripciones.pdf', $inscripcion) }}" class="px-2.5 py-1 bg-white border border-gray-300 text-gray-700 text-xs font-medium rounded-md hover:bg-gray-50 transition">
                                                PDF
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No hay inscripciones para mostrar con este filtro.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($inscripciones->hasPages())
                    <div class="px-4 py-3 border-t border-gray-200">{{ $inscripciones->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
