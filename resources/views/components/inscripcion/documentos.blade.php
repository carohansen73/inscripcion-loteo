{{--
    Sección "Documentos" de un paso: un recuadro por documento para adjuntar sus archivos.

    Uso:  <x-inscripcion.documentos :documentos="['dni_frente' => 'DNI (frente)']" />
    La clave es el código del tipo de documento (database/seeders/TipoDocumentoSeeder.php).
    El valor es el nombre, o un array con `nombre`, `ayuda` (opcional) y `cantidad` (cuántos archivos admite, 1 si no se pone).
    `inscripcion` y `persona` (solo en el panel): muestran lo que esa persona ya tiene cargado. Si el campo no se llama como
    el tipo de documento (ej. fiador_dni_frente), se indica con `tipo` en el array.
    `formatos`: extensiones aceptadas. El tope de las fotos sale de config/loteo.php; el de los PDF es `maxPdfKb`.
    El comportamiento (lista de archivos, control de formato y peso, quitar) está en resources/js/documentos.js.
--}}
@props(['documentos', 'formatos' => '.pdf', 'maxPdfKb' => 5120, 'inscripcion' => null, 'persona' => null])

@php
    $maxFotoKb = (int) config('loteo.documentos.foto_max_kb');
    $aceptaFoto = str_contains($formatos, 'jpg') || str_contains($formatos, 'png');

    $requisitos = 'PDF de hasta '.round($maxPdfKb / 1024).' MB';
    if ($aceptaFoto) {
        $requisitos .= ' o foto JPG/PNG de hasta '.round($maxFotoKb / 1024).' MB';
    }
@endphp

<section class="space-y-4 border-t border-slate-200 pt-6">
    <h3 class="font-display text-lg font-bold text-secondary">Documentos</h3>

    <ul class="space-y-3">
        @foreach ($documentos as $codigo => $documento)
            @php
                $documento = is_array($documento) ? $documento : ['nombre' => $documento];
                $cantidad = $documento['cantidad'] ?? 1;
                $tipo = $documento['tipo'] ?? $codigo;
                $guardados = $inscripcion && $persona
                    ? $inscripcion->documentos->filter(fn ($doc) => $doc->persona_id === $persona->id && $doc->tipo?->codigo === $tipo)
                    : collect();
                $clave = str_replace(['][', '[', ']'], ['.', '.', ''], $codigo);
                $error = isset($errors) ? ($errors->first($clave) ?: $errors->first($clave.'.*')) : '';
            @endphp

            <li data-adjunto class="rounded-xl border border-slate-200 p-4">
                <p class="font-medium text-slate-800">{{ $documento['nombre'] }}</p>
                @isset($documento['ayuda'])
                    <p class="mt-1 text-sm text-slate-600">{{ $documento['ayuda'] }}</p>
                @endisset

                @if ($guardados->isNotEmpty())
                    <div class="mt-3 space-y-1.5 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                        <p class="font-medium">Ya cargado:</p>
                        <ul class="space-y-1">
                            @foreach ($guardados as $guardado)
                                <li class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="min-w-0 truncate">{{ $guardado->nombre_original }} · {{ $guardado->tamano_kb }} KB</span>
                                    <a href="{{ route('admin.inscripciones.documentos.descargar', [$inscripcion, $guardado]) }}" class="font-medium underline">Descargar</a>
                                </li>
                            @endforeach
                        </ul>
                        <p class="text-[11px] text-emerald-700">
                            {{ $cantidad > 1 ? "Si subís otro se agrega; quedan los últimos {$cantidad}." : 'Elegí un archivo abajo solo si querés reemplazarlo.' }}
                        </p>
                    </div>
                @endif

                <input id="doc_{{ $codigo }}" name="{{ $codigo }}{{ $cantidad > 1 ? '[]' : '' }}" type="file" accept="{{ $formatos }}" class="peer sr-only"
                       data-max-pdf="{{ $maxPdfKb }}" data-max-foto="{{ $maxFotoKb }}" data-cantidad="{{ $cantidad }}"
                       @if ($cantidad > 1) multiple @endif aria-describedby="doc_{{ $codigo }}_error">

                <ul data-adjunto-lista class="mt-3 space-y-2 empty:hidden"></ul>

                <template data-adjunto-fila>
                    <li class="flex flex-wrap items-center gap-3 rounded-lg border border-brand bg-blue-50 p-3">
                        <img data-fila-vista alt="" hidden class="size-10 shrink-0 rounded object-cover">
                        <x-icons.check-circle data-fila-icono class="size-6 shrink-0 text-brand" />
                        <p data-fila-nombre class="min-w-0 flex-1 truncate text-sm text-slate-700"></p>
                        <button type="button" data-adjunto-quitar class="cursor-pointer text-sm text-slate-500 underline hover:text-red-600">Quitar</button>
                    </li>
                </template>

                {{-- Recuadro punteado: se ve mientras quede lugar para otro archivo --}}
                <label for="doc_{{ $codigo }}" data-adjunto-zona
                       class="mt-3 flex cursor-pointer flex-col items-center gap-1 rounded-lg border-2 border-dashed border-blue-300 px-4 py-5 text-center hover:border-brand hover:bg-blue-50 peer-focus-visible:border-brand peer-focus-visible:bg-blue-50">
                    <x-icons.document-plus class="size-7 text-brand" />
                    <span data-adjunto-accion class="text-sm font-medium text-brand">{{ $cantidad > 1 ? 'Elegir '.$cantidad.' archivos' : 'Elegir archivo' }}</span>
                    <span class="text-xs text-slate-500">{{ $requisitos }}</span>
                </label>

                <p id="doc_{{ $codigo }}_error" data-adjunto-error role="alert" @if ($error === '') hidden @endif class="mt-2 text-sm text-red-600">{{ $error }}</p>
            </li>
        @endforeach
    </ul>
</section>
