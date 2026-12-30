
@use('App\Enums\EstadoInscripcion')
@use('App\Enums\PasoInscripcion')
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
            <x-admin.avisos />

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

                <div>
                    <label class="block text-sm font-medium text-gray-700">Mensaje / observaciones de la oficina</label>
                    <textarea name="mensaje_oficina" rows="3"
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('mensaje_oficina', $inscripcion->mensaje_oficina) }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">Si cambia el estado o la observación, se le avisa por mail con este texto.</p>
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

            <x-admin.seccion-inscripcion :inscripcion="$inscripcion" :paso="PasoInscripcion::Datos" titulo="Datos del solicitante" :pendientes="$pendientes">
                @if ($inscripcion->solicitante)
                    <x-admin.ficha-persona :persona="$inscripcion->solicitante" />
                    <a href="{{ route('admin.personas.show', $inscripcion->solicitante) }}" class="inline-block text-sm font-medium text-gray-700 underline">Ver perfil del ciudadano</a>
                @else
                    <p class="text-sm text-gray-500">Todavía no se cargó el solicitante.</p>
                @endif
            </x-admin.seccion-inscripcion>

            @if ($inscripcion->solicitante)
                <x-admin.cuenta-web :persona="$inscripcion->solicitante" />
            @endif

            <x-admin.seccion-inscripcion :inscripcion="$inscripcion" :paso="PasoInscripcion::GrupoFamiliar" titulo="Grupo familiar" :pendientes="$pendientes">
                @forelse ($inscripcion->integrantes as $integrante)
                    <div class="space-y-3 rounded-lg border border-gray-200 p-4">
                        <p class="text-sm font-semibold text-gray-900">{{ $integrante->vinculo->etiqueta() }}</p>
                        <x-admin.ficha-persona :persona="$integrante->persona" :domicilio="false" />
                        @if ($integrante->aporta_ingresos)
                            <x-admin.ingreso :ingreso="$inscripcion->ingresos->firstWhere('persona_id', $integrante->persona_id)" />
                        @else
                            <p class="text-sm text-gray-500">No aporta ingresos.</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No hay integrantes cargados.</p>
                @endforelse
            </x-admin.seccion-inscripcion>

            <x-admin.seccion-inscripcion :inscripcion="$inscripcion" :paso="PasoInscripcion::Ingresos" titulo="Ingresos del solicitante" :pendientes="$pendientes">
                <x-admin.ingreso :ingreso="$inscripcion->ingresos->firstWhere('persona_id', $inscripcion->solicitante_id)" />
            </x-admin.seccion-inscripcion>

            <x-admin.seccion-inscripcion :inscripcion="$inscripcion" :paso="PasoInscripcion::Fiador" titulo="Fiador" :pendientes="$pendientes">
                @if ($inscripcion->garante)
                    <x-admin.ficha-persona :persona="$inscripcion->garante" />
                @endif
            </x-admin.seccion-inscripcion>

            <x-admin.seccion-inscripcion :inscripcion="$inscripcion" :paso="PasoInscripcion::Declaraciones" titulo="Documentación cargada" :pendientes="$pendientes">
                <x-admin.documentos :inscripcion="$inscripcion" />
            </x-admin.seccion-inscripcion>

            @if ($inscripcion->estado === EstadoInscripcion::Rechazada)
                @can(UserPermission::RevisarInscripciones->value)
                    <section class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-red-200 bg-white p-6">
                        <p class="text-sm text-gray-600">Está rechazada: se puede eliminar del sistema.</p>
                        <x-admin.eliminar :action="route('admin.inscripciones.destroy', $inscripcion)" boton="Eliminar inscripción"
                                          titulo="¿Eliminar la inscripción #{{ $inscripcion->id }}?">
                            <p>Se borran sus datos, ingresos, grupo familiar y documentos. <strong>No se puede deshacer.</strong></p>
                            <p>El ciudadano y su cuenta web no se borran, y podría volver a inscribirse.</p>
                        </x-admin.eliminar>
                    </section>
                @endcan
            @endif
        </div>
    </div>
</x-app-layout>

