<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.inicio') }}"
                   class="text-sm text-gray-500 hover:text-gray-800 transition">
                    ← Volver a Administración
                </a>
                <h2 class="mt-1 font-semibold text-xl text-gray-800 leading-tight">
                    {{ $sinCuenta ? 'Ciudadanos sin cuenta web' : 'Ciudadanos registrados' }}
                </h2>
                <p class="mt-0.5 text-sm text-gray-600">
                    Total encontrados: <strong class="text-gray-800">{{ $ciudadanos->total() }}</strong>
                </p>
            </div>

            @unless ($sinCuenta)
            <div class="ml-auto">
                <a href="{{ route('admin.ciudadanos.exportar', request()->only(['q', 'desde', 'hasta'])) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                    Exportar listado (CSV)
                </a>
            </div>
            @endunless
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">
            <x-admin.avisos />


            <nav aria-label="Tipo de ciudadano" class="flex flex-wrap gap-2 text-sm font-medium">
                <a href="{{ route('admin.ciudadanos.index') }}" @if (! $sinCuenta) aria-current="page" @endif
                   class="rounded-lg px-4 py-2 transition {{ $sinCuenta ? 'bg-white text-gray-700 hover:bg-gray-100' : 'bg-gray-900 text-white' }}">Con cuenta web</a>
                <a href="{{ route('admin.ciudadanos.index', ['cuenta' => 'sin']) }}" @if ($sinCuenta) aria-current="page" @endif
                   class="rounded-lg px-4 py-2 transition {{ $sinCuenta ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">Sin cuenta web</a>
            </nav>

            {{-- Filtros --}}
            <form method="GET"
                  action="{{ route('admin.ciudadanos.index') }}"
                  class="bg-white p-4 rounded-xl shadow-sm flex flex-wrap items-end gap-3">
                @if ($sinCuenta)<input type="hidden" name="cuenta" value="sin">@endif
                <div class="flex-1 min-w-[240px]">
                    <label for="q" class="block text-xs font-medium text-gray-600 mb-1">
                        Buscar por nombre dni o email
                    </label>
                    <input type="text"
                           id="q"
                           name="q"
                           value="{{ $busqueda }}"
                           placeholder="Ej: Gómez, vecino@..."
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
                </div>

                <div>
                    <label for="desde" class="block text-xs font-medium text-gray-600 mb-1">
                        Desde
                    </label>
                    <input type="date"
                           id="desde"
                           name="desde"
                           value="{{ $desde }}"
                           class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
                </div>

                <div>
                    <label for="hasta" class="block text-xs font-medium text-gray-600 mb-1">
                        Hasta
                    </label>
                    <input type="date"
                           id="hasta"
                           name="hasta"
                           value="{{ $hasta }}"
                           class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Filtrar
                    </button>

                    @if ($busqueda !== '' || $desde !== '' || $hasta !== '')
                        <a href="{{ route('admin.ciudadanos.index', $sinCuenta ? ['cuenta' => 'sin'] : []) }}"
                           class="px-3 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition">
                            Limpiar
                        </a>
                    @endif
                </div>
            </form>

            {{-- Tabla --}}
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    N° Inscripción / Sorteo
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Ciudadano
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
    N° DNI
</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Verificación email
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Registro
                                </th>

                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                       <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($ciudadanos as $ciudadano)
                                @php
                                    // En «Sin cuenta web» cada fila es una persona; si no, es un usuario con su persona.
                                    $persona = $sinCuenta ? $ciudadano : $ciudadano->persona;
                                    $inscripcion = $sinCuenta ? $persona->inscripciones->first() : ($inscripcionesPorUsuario[$ciudadano->id] ?? null);
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @if ($inscripcion)
                                            <div class="font-medium text-gray-900">
                                                Inscr. #{{ $inscripcion->id }}
                                            </div>
                                            <div class="mt-0.5 text-xs">
                                                @if ($inscripcion->numero_sorteo !== null)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium bg-green-100 text-green-800">
                                                        Sorteo: {{ $inscripcion->numero_sorteo }}
                                                    </span>
                                                @else
                                                    <span class="text-gray-600">Sorteo: Sin asignar</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-600">Sin inscripción</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ $persona?->nombre_completo ?? '—' }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ $ciudadano->email }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        {{ $persona?->dni ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @if ($sinCuenta)
                                            <span class="text-xs text-gray-500">Sin cuenta</span>
                                        @elseif ($ciudadano->email_verified_at)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                Verificado
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                                Pendiente
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        {{ $ciudadano->created_at?->format('d/m/Y H:i') ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm space-x-2">
                                        <a href="{{ $sinCuenta ? route('admin.personas.show', $persona) : route('admin.ciudadanos.show', $ciudadano) }}"
                                           class="inline-flex items-center px-3 py-1.5 bg-gray-900 text-white text-xs font-medium rounded-lg hover:bg-gray-800 transition">
                                            Ver perfil
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                        No se encontraron ciudadanos registrados con esos filtros.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($ciudadanos->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $ciudadanos->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
