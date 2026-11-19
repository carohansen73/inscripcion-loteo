{{--
    El estado de revisión de un documento y los botones para aprobarlo o rechazarlo (con el permiso). Lo usan la fila de
    la sección "Documentos" y las fotos del DNI de cada persona. Variables: $pedido, $inscripcion, $tipo (la beca de la ficha: los formularios la mandan para volver a la misma) y $documento (lo arma acá).
    Dónde tocar: los botones y el formulario de rechazo, acá.
--}}
@use('App\Enums\DocumentStatus')
@use('App\Enums\UserPermission')

@php($documento = $pedido->documento)
<x-ui.badge :tone="$documento->status->tone()">{{ $documento->status->label() }}</x-ui.badge>

@if ($documento->status === DocumentStatus::Rechazado && $documento->rejection_reason)
    <p class="mt-1 max-w-xs text-xs text-slate-700">Motivo: {{ $documento->rejection_reason }}</p>
@endif

@can(UserPermission::RevisarDocumentos->value)
    <div class="mt-2 space-y-2">
        @if ($documento->status !== DocumentStatus::Aprobado)
            <form method="POST" action="{{ route('admin.documentos.aprobar', [$inscripcion, $documento]) }}">
                @csrf
                <input type="hidden" name="beca" value="{{ $tipo->value }}">
                <button type="submit" class="rounded-lg bg-brand-strong px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90">
                    Aprobar<span class="sr-only"> {{ $pedido->tipo->name }}</span>
                </button>
            </form>
        @endif

        @if ($documento->status !== DocumentStatus::Rechazado)
            <details class="text-xs">
                <summary class="cursor-pointer font-semibold text-red-700 hover:underline">Rechazar<span class="sr-only"> {{ $pedido->tipo->name }}</span></summary>
                <form method="POST" action="{{ route('admin.documentos.rechazar', [$inscripcion, $documento]) }}" class="mt-2 space-y-2">
                    @csrf
                    <input type="hidden" name="beca" value="{{ $tipo->value }}">
                    <label for="motivo-{{ $documento->id }}" class="block font-medium text-slate-600">Motivo (lo lee el alumno)</label>
                    <textarea id="motivo-{{ $documento->id }}" name="reason" rows="3" required minlength="5" maxlength="500"
                              class="w-56 rounded-lg border border-slate-300 p-2 text-sm"></textarea>
                    <button type="submit" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Rechazar documento</button>
                </form>
            </details>
        @endif
    </div>
@endcan
