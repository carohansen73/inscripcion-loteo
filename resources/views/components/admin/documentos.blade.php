{{-- Archivos ya cargados de una inscripción, para descargar. --}}
@props(['inscripcion'])

@forelse ($inscripcion->documentos->groupBy('persona_id') as $documentos)
    <div>
        <h4 class="text-sm font-medium text-gray-500">{{ $documentos->first()->persona?->nombre_completo ?? 'Sin nombre' }}</h4>
        <ul class="divide-y divide-gray-100">
            @foreach ($documentos as $documento)
                <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <div class="min-w-0">
                        <p class="font-medium text-gray-800">{{ $documento->tipo?->nombre ?? 'Documento' }}</p>
                        <p class="break-words text-xs text-gray-500">
                            {{ $documento->nombre_original }} · {{ $documento->tamano_kb }} KB
                            @if ($documento->estado) · Estado: {{ $documento->estado->value }} @endif
                        </p>
                    </div>
                    <a href="{{ route('admin.inscripciones.documentos.descargar', [$inscripcion, $documento]) }}"
                       class="rounded-md bg-gray-100 px-3 py-1.5 text-gray-800 transition hover:bg-gray-200">Descargar</a>
                </li>
            @endforeach
        </ul>
    </div>
@empty
    <p class="text-sm text-gray-500">Todavía no hay documentos adjuntos en esta inscripción.</p>
@endforelse
