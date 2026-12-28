{{--
    Sección "Documentos" de un paso: un recuadro por documento para adjuntar su archivo. Todavía no sube nada.

    Uso:  <x-inscripcion.documentos :documentos="['dni_frente' => 'DNI (frente)']" />
    La clave es el código del tipo de documento (database/seeders/TipoDocumentoSeeder.php).
    `formatos`: extensiones aceptadas. El tope de las fotos sale de config/loteo.php; el de los PDF es `maxPdfKb`.
    El comportamiento (nombre del archivo, control de formato y peso, quitar) está en resources/js/documentos.js.
--}}
@props(['documentos', 'formatos' => '.pdf', 'maxPdfKb' => 5120])

@php
    $maxFotoKb = (int) config('loteo.documentos.foto_max_kb');
    $aceptaFoto = str_contains($formatos, 'jpg') || str_contains($formatos, 'png');

    $requisitos = 'PDF de hasta '.round($maxPdfKb / 1024).' MB';
    if ($aceptaFoto) {
        $requisitos .= ' o foto JPG/PNG de hasta '.round($maxFotoKb / 1024).' MB';
    }
@endphp

<section class="space-y-3">
    <h3 class="text-lg font-semibold text-slate-800">Documentos</h3>
    <p class="text-sm text-slate-500">{{ $requisitos }}.</p>

    <ul class="space-y-3">
        @foreach ($documentos as $codigo => $nombre)
            <li data-adjunto class="rounded-xl border border-slate-200 p-4 data-[cargado]:border-brand data-[cargado]:bg-blue-50">
                <input id="doc_{{ $codigo }}" name="{{ $codigo }}" type="file" accept="{{ $formatos }}" class="peer sr-only"
                       data-max-pdf="{{ $maxPdfKb }}" data-max-foto="{{ $maxFotoKb }}" aria-describedby="doc_{{ $codigo }}_error">

                <div class="flex flex-wrap items-center gap-3 peer-focus-visible:[&_label]:ring-2 peer-focus-visible:[&_label]:ring-brand/40">
                    <img data-adjunto-vista alt="" hidden class="size-12 shrink-0 rounded-lg object-cover">
                    <span data-adjunto-icono class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                        <x-icons.document-plus class="size-6" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-slate-800">{{ $nombre }}</p>
                        <p data-adjunto-estado class="truncate text-sm text-slate-500">Sin archivo</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <label for="doc_{{ $codigo }}" data-adjunto-elegir
                               class="cursor-pointer rounded-lg border border-brand bg-white px-4 py-2 text-sm font-medium text-brand hover:bg-brand-soft">Adjuntar</label>
                        <button type="button" data-adjunto-quitar hidden class="cursor-pointer text-sm text-slate-500 underline hover:text-red-600">Quitar</button>
                    </div>
                </div>

                <p id="doc_{{ $codigo }}_error" data-adjunto-error role="alert" hidden class="mt-2 text-sm text-red-600"></p>
            </li>
        @endforeach
    </ul>
</section>
