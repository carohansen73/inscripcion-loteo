@use('App\Enums\EstadoInscripcion')

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <a href="{{ route('admin.inicio') }}" class="text-sm text-gray-500 hover:text-gray-700">
                    ← Volver a Administración
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Inscripciones
                </h2>
            </div>

            @if ($convocatoriaVigente)
                <span class="text-sm text-gray-600">
                    Convocatoria: <strong class="text-gray-800">{{ $convocatoriaVigente->nombre }}</strong>
                </span>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">
            @unless ($convocatoriaVigente)
                <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800">
                    Todavía no hay una convocatoria vigente cargada.
                </div>
            @endunless

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.inscripciones.index') }}"
                   class="px-3 py-1.5 rounded-full text-sm font-medium border transition {{ $estadoSeleccionado === null ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
                    Todas
                </a>

                @foreach ($estados as $estado)
                    <a href="{{ route('admin.inscripciones.index', ['estado' => $estado->value]) }}"
                       class="px-3 py-1.5 rounded-full text-sm font-medium border transition {{ $estadoSeleccionado === $estado ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
                        {{ $estado->etiqueta() }}
                    </a>
                @endforeach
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
                                @endphp

                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-gray-500">
                                        {{ $inscripcion->id }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">
                                            {{ $inscripcion->solicitante?->nombre_completo ?? 'Sin datos cargados' }}
                                        </div>
                                        @if ($inscripcion->solicitante?->email)
                                            <div class="text-xs text-gray-500">
                                                {{ $inscripcion->solicitante->email }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $inscripcion->solicitante?->dni ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeClase }}">
                                            {{ $inscripcion->estado->etiqueta() }}
                                        </span>
                                        @if ($inscripcion->revisar_duplicado)
                                            <span class="ml-1 inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                Revisar duplicado
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-500">
                                        {{ $inscripcion->fecha_envio?->format('d/m/Y H:i') ?? 'Sin enviar' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                        No hay inscripciones para mostrar con este filtro.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($inscripciones->hasPages())
                    <div class="px-4 py-3 border-t border-gray-200">
                        {{ $inscripciones->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
