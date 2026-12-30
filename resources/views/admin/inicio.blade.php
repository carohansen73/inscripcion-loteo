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

                        @php $abierta = $estadisticas['convocatoria_abierta']; @endphp
                        <div>
                            <button type="button" onclick="this.nextElementSibling.showModal()"
                                    class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg transition {{ $abierta ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-green-700 text-white hover:bg-green-800' }}">
                                {{ $abierta ? 'Cerrar inscripciones web' : 'Habilitar inscripciones web' }}
                            </button>

                            <dialog aria-labelledby="titulo-estado-web" onclick="if (event.target === this) this.close()"
                                    class="m-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-xs">
                                <form method="POST"
                                      action="{{ route('admin.convocatoria.estado', $estadisticas['convocatoria_id']) }}"
                                      onsubmit="this.querySelector('[type=submit]').disabled = true"
                                      class="p-6 text-left">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="habilitar" value="{{ $abierta ? 0 : 1 }}">

                                    <div class="flex items-start gap-3.5">
                                        <div aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-semibold {{ $abierta ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-800' }}">
                                            {{ $abierta ? '!' : '✓' }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <h3 id="titulo-estado-web" class="text-base font-semibold text-slate-900">
                                                {{ $abierta ? '¿Cerrar las inscripciones web?' : '¿Habilitar las inscripciones web?' }}
                                            </h3>
                                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                                {{ $abierta ? 'Podés volver a habilitarlas cuando quieras.' : 'Los ciudadanos van a poder inscribirse desde la página.' }}
                                            </p>

                                            @if (! $abierta && (! $estadisticas['convocatoria_cierre'] || now()->greaterThan($estadisticas['convocatoria_cierre'])))
                                                <label for="cierre-web" class="mt-4 block text-sm font-medium text-slate-700">Nueva fecha de cierre</label>
                                                <input id="cierre-web" type="datetime-local" name="cierre" required
                                                       class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                                            @endif

                                            @php $destinatarios = app(\App\Services\AvisosPorMailService::class)->cantidadDeCiudadanos(); @endphp
                                            <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                                                @if ($destinatarios > 0)
                                                    Se les avisa por mail a los ciudadanos con cuenta: <strong>{{ $destinatarios }}</strong>.
                                                @else
                                                    No hay ciudadanos con cuenta para avisar por mail.
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mt-6 flex justify-end gap-2.5">
                                        <button type="button" @if ($abierta) autofocus @endif onclick="this.closest('dialog').close()"
                                                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                                            Cancelar
                                        </button>
                                        <button type="submit"
                                                class="rounded-lg px-4 py-2 text-sm font-medium text-white transition disabled:opacity-60 {{ $abierta ? 'bg-red-600 hover:bg-red-700' : 'bg-green-700 hover:bg-green-800' }}">
                                            {{ $abierta ? 'Sí, cerrar' : 'Sí, habilitar' }}
                                        </button>
                                    </div>
                                </form>
                            </dialog>
                        </div>
                    @endcan
                @endif

              @can(UserPermission::ExportarListados->value)
                    {{-- Modal: Exportar listado --}}
                    <div x-data="{ openExport: false }">
                        <button type="button"
                                @click="openExport = true"
                                class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                            Exportar listado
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
                                      x-data="{ todos: true }"
                                      class="mt-4 space-y-3">
                                    <label class="flex items-center gap-2 text-sm font-medium text-gray-800">
                                        <input type="checkbox"
                                               name="todos"
                                               value="1"
                                               x-model="todos"
                                               class="rounded border-gray-300 text-gray-900 shadow-sm">
                                        Todas las inscripciones
                                    </label>

                                    <div class="border-t pt-3 space-y-2" :class="todos ? 'opacity-50 pointer-events-none' : ''">
                                        @foreach (EstadoInscripcion::cases() as $estado)
                                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                                <input type="checkbox"
                                                       name="estados[]"
                                                       value="{{ $estado->value }}"
                                                       :disabled="todos"
                                                       class="rounded border-gray-300 text-gray-900 shadow-sm">
                                                {{ $estado->etiqueta() }}
                                            </label>
                                        @endforeach
                                    </div>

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

                    @if ($estadisticas['convocatoria_id'])
                        <a href="{{ route('admin.convocatoria.aprobados', $estadisticas['convocatoria_id']) }}"
                           class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                            Descargar aprobados (PDF)
                        </a>

                        @if ($estadisticas['listado_publicado'])
                            <form method="POST"
                                  action="{{ route('admin.convocatoria.publicacion', $estadisticas['convocatoria_id']) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="publicar" value="0">

                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg transition bg-amber-600 text-white hover:bg-amber-700">
                                    Ocultar listado
                                </button>
                            </form>
                        @else
                            {{-- Publicar listado: solo aceptadas (punto 9 del pliego) --}}
                            @php
                                $aceptadas = \App\Models\Inscripcion::query()
                                    ->where('convocatoria_id', $estadisticas['convocatoria_id'])
                                    ->where('estado', EstadoInscripcion::Aceptada)
                                    ->count();
                            @endphp
                            <div>
                                <button type="button" onclick="this.nextElementSibling.showModal()"
                                        class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg transition bg-blue-700 text-white hover:bg-blue-800">
                                    Publicar listado
                                </button>

                                <dialog aria-labelledby="titulo-publicar" onclick="if (event.target === this) this.close()"
                                        class="m-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-xs">
                                    <form method="POST"
                                          action="{{ route('admin.convocatoria.publicacion', $estadisticas['convocatoria_id']) }}"
                                          onsubmit="this.querySelector('[type=submit]').disabled = true"
                                          class="p-6 text-left">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="publicar" value="1">

                                        <h3 id="titulo-publicar" class="text-base font-semibold text-slate-900">¿Publicar el listado de aprobados?</h3>
                                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                            Incluye solo las inscripciones aceptadas, con número de inscripción, apellido, nombre y DNI.
                                        </p>
                                        <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                                            @if ($aceptadas > 0)
                                                Inscripciones aceptadas: <strong>{{ $aceptadas }}</strong>.
                                            @else
                                                Todavía no hay inscripciones aceptadas: el listado saldría vacío.
                                            @endif
                                        </p>

                                        <div class="mt-6 flex justify-end gap-2.5">
                                            <button type="button" autofocus onclick="this.closest('dialog').close()"
                                                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                                                Cancelar
                                            </button>
                                            <button type="submit"
                                                    class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-800 disabled:opacity-60">
                                                Sí, publicar
                                            </button>
                                        </div>
                                    </form>
                                </dialog>
                            </div>
                        @endif
                    @endif
                @endcan

                @can(UserPermission::RevisarInscripciones->value)
                    <a href="{{ route('admin.formularios.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                        Formularios
                    </a>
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
            @if (session('error'))
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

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

                  <a href="{{ route('admin.ciudadanos.index') }}"  class="p-6 bg-white shadow-sm rounded-lg sm:col-span-2">
                    <p class="text-sm text-gray-500">Ciudadanos registrados</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">
                        {{ $estadisticas['total_vecinos_registrados'] }}
                    </p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
