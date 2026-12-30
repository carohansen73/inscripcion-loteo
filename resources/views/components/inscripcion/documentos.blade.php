{{--
    Sección "Documentos" de un paso: un recuadro por documento para adjuntar sus archivos.

    Uso:  <x-inscripcion.documentos :documentos="['dni_frente' => 'DNI (frente)']" />
    La clave es el código del tipo de documento (database/seeders/TipoDocumentoSeeder.php).
    El valor es el nombre, o un array con `nombre`, `ayuda` y `formatos` (opcionales).
    `de`: de quién son (solicitante, integrante o garante). Cuántos archivos admite cada uno sale de config/loteo.php.
    `id`: distingue los recuadros cuando la sección se repite (tarjetas de integrantes).
    Los archivos se suben al guardar el paso: resources/js/documentos.js.
--}}
@props(['documentos', 'formatos' => '.pdf', 'maxPdfKb' => 5120, 'de' => 'solicitante', 'id' => '', 'titulo' => 'Documentos'])

@php
    $maxFotoKb = (int) config('loteo.documentos.foto_max_kb');
@endphp

<section class="space-y-4 border-t border-slate-200 pt-6">
    <h3 class="font-display text-lg font-bold text-secondary">{{ $titulo }}</h3>

    <ul class="space-y-3">
        @foreach ($documentos as $codigo => $documento)
            @php
                $documento = is_array($documento) ? $documento : ['nombre' => $documento];
                $cantidad = config("loteo.documentos.por_persona.$de.$codigo", 1);
                $acepta = $documento['formatos'] ?? $formatos;
                $requisitos = 'PDF de hasta '.round($maxPdfKb / 1024).' MB';
                if (str_contains($acepta, 'jpg') || str_contains($acepta, 'png')) {
                    $requisitos .= ' o foto JPG/PNG de hasta '.round($maxFotoKb / 1024).' MB';
                }
                $campo = 'doc_'.$de.$id.'_'.$codigo;
            @endphp

            <li data-adjunto data-tipo="{{ $codigo }}" data-de="{{ $de }}" class="rounded-xl border border-slate-200 p-4">
                <p class="font-medium text-slate-800">{{ $documento['nombre'] }}</p>
                @isset($documento['ayuda'])
                    <p class="mt-1 text-sm text-slate-600">{{ $documento['ayuda'] }}</p>
                @endisset

                <input id="{{ $campo }}" type="file" accept="{{ $acepta }}" class="peer sr-only"
                       data-max-pdf="{{ $maxPdfKb }}" data-max-foto="{{ $maxFotoKb }}" data-cantidad="{{ $cantidad }}"
                       @if ($cantidad > 1) multiple @endif aria-describedby="{{ $campo }}_error">

                <ul data-adjunto-lista class="mt-3 space-y-2 empty:hidden"></ul>

                <template data-adjunto-fila>
                    <li class="flex flex-wrap items-center gap-3 rounded-lg border border-brand bg-blue-50 p-3">
                        <img data-fila-vista alt="" hidden class="size-10 shrink-0 rounded object-cover">
                        <x-icons.check-circle data-fila-icono class="size-6 shrink-0 text-brand" />
                        <p data-fila-nombre class="min-w-0 flex-1 truncate text-sm text-slate-700"></p>
                        <a data-fila-ver hidden target="_blank" rel="noopener" class="text-sm text-brand underline">Ver</a>
                        <button type="button" data-adjunto-quitar class="cursor-pointer text-sm text-slate-500 underline hover:text-red-600">Quitar</button>
                    </li>
                </template>

                {{-- Recuadro punteado: se ve mientras quede lugar para otro archivo --}}
                <label for="{{ $campo }}" data-adjunto-zona
                       class="mt-3 flex cursor-pointer flex-col items-center gap-1 rounded-lg border-2 border-dashed border-blue-300 px-4 py-5 text-center hover:border-brand hover:bg-blue-50 peer-focus-visible:border-brand peer-focus-visible:bg-blue-50">
                    <x-icons.document-plus class="size-7 text-brand" />
                    <span data-adjunto-accion class="text-sm font-medium text-brand">{{ $cantidad > 1 ? 'Elegir '.$cantidad.' archivos' : 'Elegir archivo' }}</span>
                    <span class="text-xs text-slate-500">{{ $requisitos }}</span>
                </label>

                <p id="{{ $campo }}_error" data-adjunto-error role="alert" hidden class="mt-2 text-sm text-red-600"></p>
            </li>
        @endforeach
    </ul>
</section>
