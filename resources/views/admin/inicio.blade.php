@use('App\Enums\EstadoInscripcion')
@use('App\Enums\UserPermission')

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Administración
                </h2>

                @if ($estadisticas['convocatoria_vigente'])
                    <div class="mt-1 flex items-center gap-2 text-sm text-gray-600">
                        <span>Convocatoria: <strong class="text-gray-800">{{ $estadisticas['convocatoria_vigente'] }}</strong></span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $estadisticas['convocatoria_abierta'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                            {{ $estadisticas['convocatoria_abierta'] ? 'Abierta' : 'Cerrada' }}
                        </span>
                    </div>
                @endif
            </div>

            <div class="ml-auto flex flex-wrap items-center justify-end gap-2">
                @if ($estadisticas['convocatoria_id'])
                    @can(UserPermission::GestionarConvocatorias->value)
                        <div x-data="{ editarFechas: {{ $errors->has('apertura') || $errors->has('cierre') ? 'true' : 'false' }} }">
                            <button type="button"
                                    @click="editarFechas = true"
                                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                                Editar fechas
                            </button>

                            <div x-show="editarFechas"
                                 x-cloak
                                 @keydown.escape.window="editarFechas = false"
                                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                                 role="dialog"
                                 aria-modal="true">
                                <div @click.outside="editarFechas = false"
                                     class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl text-left">
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        Fechas de inscripción
                                    </h3>

                                    <form method="POST"
                                          action="{{ route('admin.convocatoria.fechas', $estadisticas['convocatoria_id']) }}"
                                          class="mt-4 space-y-4">
                                        @csrf
                                        @method('PATCH')

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Inicio (apertura)</label>
                                            <input type="datetime-local"
                                                   name="apertura"
                                                   value="{{ old('apertura', $estadisticas['convocatoria_apertura']?->format('Y-m-d\TH:i')) }}"
                                                   required
                                                   class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                                            @error('apertura')
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Cierre</label>
                                            <input type="datetime-local"
                                                   name="cierre"
                                                   value="{{ old('cierre', $estadisticas['convocatoria_cierre']?->format('Y-m-d\TH:i')) }}"
                                                   required
                                                   class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                                            @error('cierre')
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="flex justify-end gap-2 pt-2">
                                            <button type="button"
                                                    @click="editarFechas = false"
                                                    class="px-4 py-2 bg-gray-100 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-200 transition">
                                                Cancelar
                                            </button>
                                            <button type="submit"
                                                    class="px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                                                Guardar fechas
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <form method="POST"
                              action="{{ route('admin.convocatoria.estado', $estadisticas['convocatoria_id']) }}"
                              class="flex flex-wrap items-center justify-end gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="habilitar" value="{{ $estadisticas['convocatoria_abierta'] ? 0 : 1 }}">

                            @if (! $estadisticas['convocatoria_abierta'] && (! $estadisticas['convocatoria_cierre'] || now()->greaterThan($estadisticas['convocatoria_cierre'])))
                                <input type="datetime-local"
                                       name="cierre"
                                       required
                                       class="rounded-lg border-gray-300 text-sm shadow-sm">
                            @endif

                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg transition {{ $estadisticas['convocatoria_abierta'] ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-green-700 text-white hover:bg-green-800' }}">
                                {{ $estadisticas['convocatoria_abierta'] ? 'Cerrar inscripciones web' : 'Habilitar inscripciones web' }}
                            </button>
                        </form>
                    @endcan
                @endif

                @can(UserPermission::ExportarListados->value)
                    <a href="{{ route('admin.inscripciones.exportar') }}"
                       class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                        Exportar listado
                    </a>

                    @if ($estadisticas['convocatoria_id'])
                        <form method="POST"
                              action="{{ route('admin.convocatoria.publicacion', $estadisticas['convocatoria_id']) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="publicar" value="{{ $estadisticas['listado_publicado'] ? 0 : 1 }}">

                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg transition {{ $estadisticas['listado_publicado'] ? 'bg-amber-600 text-white hover:bg-amber-700' : 'bg-blue-700 text-white hover:bg-blue-800' }}">
                                {{ $estadisticas['listado_publicado'] ? 'Ocultar listado' : 'Publicar listado' }}
                            </button>
                        </form>
                    @endif
                @endcan

                @can(UserPermission::VerInscripciones->value)
                    <a href="{{ route('admin.inscripciones.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Ver inscripciones
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-lg text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @unless ($estadisticas['convocatoria_vigente'])
                <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800">
                    Todavía no hay una convocatoria vigente cargada. Los conteos de inscripciones se muestran en cero.
                </div>
            @endunless

                        @php
                $tarjetas = [
                    [
                        'etiqueta' => 'Total de inscripciones',
                        'valor' => $estadisticas['total_inscripciones'],
                        'estado' => null,
                        'color' => 'text-gray-900',
                    ],
                    [
                        'etiqueta' => EstadoInscripcion::Borrador->etiqueta(),
                        'valor' => $estadisticas['borrador'],
                        'estado' => EstadoInscripcion::Borrador->value,
                        'color' => 'text-gray-700',
                    ],
                    [
                        'etiqueta' => EstadoInscripcion::EnRevision->etiqueta(),
                        'valor' => $estadisticas['en_revision'],
                        'estado' => EstadoInscripcion::EnRevision->value,
                        'color' => 'text-blue-700',
                    ],
                    [
                        'etiqueta' => EstadoInscripcion::Incompleta->etiqueta(),
                        'valor' => $estadisticas['inscripciones_incompletas'],
                        'estado' => EstadoInscripcion::Incompleta->value,
                        'color' => 'text-amber-600',
                    ],
                    [
                        'etiqueta' => EstadoInscripcion::Aceptada->etiqueta(),
                        'valor' => $estadisticas['aceptadas'],
                        'estado' => EstadoInscripcion::Aceptada->value,
                        'color' => 'text-green-700',
                    ],
                    [
                        'etiqueta' => EstadoInscripcion::Rechazada->etiqueta(),
                        'valor' => $estadisticas['rechazadas'],
                        'estado' => EstadoInscripcion::Rechazada->value,
                        'color' => 'text-red-700',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($tarjetas as $tarjeta)
                    @can(UserPermission::VerInscripciones->value)
                        <a href="{{ route('admin.inscripciones.index', $tarjeta['estado'] ? ['estado' => $tarjeta['estado']] : []) }}"
                           class="block p-6 bg-white shadow-sm rounded-lg hover:ring-2 hover:ring-gray-200 transition">
                            <p class="text-sm text-gray-500">{{ $tarjeta['etiqueta'] }}</p>
                            <p class="mt-2 text-3xl font-semibold {{ $tarjeta['color'] }}">
                                {{ $tarjeta['valor'] }}
                            </p>
                        </a>
                    @else
                        <div class="p-6 bg-white shadow-sm rounded-lg">
                            <p class="text-sm text-gray-500">{{ $tarjeta['etiqueta'] }}</p>
                            <p class="mt-2 text-3xl font-semibold {{ $tarjeta['color'] }}">
                                {{ $tarjeta['valor'] }}
                            </p>
                        </div>
                    @endcan
                @endforeach

                <div class="p-6 bg-white shadow-sm rounded-lg sm:col-span-2">
                    <p class="text-sm text-gray-500">Ciudadanos registrados</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">
                        {{ $estadisticas['total_vecinos_registrados'] }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
