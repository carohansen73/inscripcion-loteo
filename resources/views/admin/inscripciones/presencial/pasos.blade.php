{{-- El formulario por pasos en el panel: los mismos campos que completa el ciudadano (components/inscripcion/pasos). --}}
@use('App\Enums\PasoInscripcion')

@php
    $admiteCambios = $inscripcion->estado->admiteCambios();
    $titulo = match ($paso) {
        PasoInscripcion::Datos => 'Datos del solicitante',
        PasoInscripcion::Revisar => $admiteCambios ? 'Revisar y registrar' : 'Revisar',
        default => $paso->titulo(),
    };
@endphp

<x-app-layout>
    <x-inscripcion.marco
        :paso="$paso"
        :titulo="$titulo"
        :inscripcion="$inscripcion"
        :volver-url="$inscripcion->solicitante_id ? route('admin.inscripciones.show', $inscripcion) : route('admin.inscripciones.index')"
        :volver-texto="$inscripcion->solicitante_id ? '← Volver a la inscripción' : '← Volver a Inscripciones'">

        <p class="mb-6 text-sm text-slate-600">
            Inscripción #{{ $inscripcion->id }} · {{ $inscripcion->solicitante?->nombre_completo ?? 'Sin solicitante' }} · {{ $inscripcion->estado->etiqueta() }}
        </p>

        <x-admin.avisos class="mb-6" />

        <form method="POST"
              action="{{ route('admin.inscripciones.presencial.paso.guardar', [$inscripcion, $paso]) }}"
              enctype="multipart/form-data"
              novalidate
              class="space-y-8"
              @if ($paso === PasoInscripcion::GrupoFamiliar)
                  data-grupo-familiar
                  data-obligatorio="0"
                  data-proximo="{{ (int) max([-1, ...array_keys(old('integrantes', [])), $inscripcion->integrantes->count() - 1]) + 1 }}"
              @endif>
            @csrf

            @switch($paso)
                @case(PasoInscripcion::Datos)
                    <x-inscripcion.pasos.datos :inscripcion="$inscripcion" />
                    @break
                @case(PasoInscripcion::GrupoFamiliar)
                    <x-inscripcion.pasos.grupo-familiar :inscripcion="$inscripcion" />
                    @break
                @case(PasoInscripcion::Ingresos)
                    <x-inscripcion.pasos.ingresos :inscripcion="$inscripcion" />
                    @break
                @case(PasoInscripcion::Fiador)
                    <x-inscripcion.pasos.fiador :inscripcion="$inscripcion" />
                    @break
                @case(PasoInscripcion::Declaraciones)
                    <x-inscripcion.pasos.declaraciones :inscripcion="$inscripcion" />
                    @break
                @case(PasoInscripcion::Revisar)
                    <ul class="space-y-3">
                        @foreach (PasoInscripcion::cases() as $item)
                            @continue($item === $paso)
                            @php($faltantes = $pendientes[$item->value] ?? [])
                            <li class="rounded-lg border p-4 {{ $faltantes ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-semibold text-secondary">{{ $item === PasoInscripcion::Datos ? 'Datos del solicitante' : $item->titulo() }}</p>
                                    <a href="{{ route('admin.inscripciones.presencial.paso', [$inscripcion, $item]) }}" class="text-sm font-medium text-brand underline">Ir a este paso</a>
                                </div>
                                @forelse ($faltantes as $aviso)
                                    <p class="mt-1 text-sm text-amber-900">{{ $aviso }}</p>
                                @empty
                                    <p class="mt-1 text-sm text-emerald-800">Sin pendientes.</p>
                                @endforelse
                            </li>
                        @endforeach
                    </ul>

                    @if ($admiteCambios)
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                            <input type="checkbox" name="acepta_pliego" value="1" @checked($inscripcion->fecha_aceptacion_pliego) class="mt-0.5 size-4 rounded border-slate-300 text-brand">
                            El solicitante leyó y acepta el Pliego de Bases y Condiciones.
                        </label>
                        <p class="text-sm text-slate-600">Se puede registrar con pendientes. Queda «En revisión».</p>
                    @endif
                    @break
            @endswitch

            <div>
                <label for="mensaje_oficina" class="block text-sm font-medium text-slate-700">Observaciones de oficina</label>
                <textarea id="mensaje_oficina" name="mensaje_oficina" rows="3"
                          class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">{{ old('mensaje_oficina', $inscripcion->mensaje_oficina) }}</textarea>
            </div>

            <x-inscripcion.navegacion :paso="$paso" :inscripcion="$inscripcion" :registrar="$admiteCambios" />

            @if ($paso === PasoInscripcion::Fiador && $inscripcion->garante_id)
                <p class="text-sm text-slate-600">
                    ¿Es otra persona? Primero
                    <button type="button" onclick="document.getElementById('modal-quitar-fiador').showModal()"
                            class="cursor-pointer font-medium text-red-700 underline">quitá este fiador</button>
                    y después cargá el nuevo.
                </p>

                <x-inscripcion.confirmar id="modal-quitar-fiador" titulo="¿Quitar el fiador?">
                    También se quitan sus documentos de esta inscripción.
                    <x-slot:accion type="submit" name="accion" value="quitar_fiador">Sí, quitar</x-slot:accion>
                </x-inscripcion.confirmar>
            @endif
        </form>
    </x-inscripcion.marco>

    @if ($paso === PasoInscripcion::GrupoFamiliar)
        @push('scripts')
            @vite('resources/js/pages/grupo-familiar.js')
        @endpush
    @endif
</x-app-layout>
