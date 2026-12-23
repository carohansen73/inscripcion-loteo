{{--
    Sección "Documentos" de un paso: un recuadro por documento para elegir el archivo (o sacar una foto desde el celular).
    Al elegirlo muestra el nombre, el tamaño y una miniatura si es foto, y se puede cambiar o quitar. Si el formato o el peso
    no sirven, avisa ahí mismo y no lo deja elegido. Todavía no sube nada: eso llega con el guardado de los pasos.

    Uso:
        <x-inscripcion.documentos :documentos="['dni_frente' => 'DNI (frente)']" />
        <x-inscripcion.documentos formatos=".jpg,.jpeg,.png,.pdf" :documentos="[
            'residencia' => ['nombre' => 'Constancia de residencia', 'ayuda' => 'DNI actualizado o dos comprobantes de domicilio.'],
        ]" />

    - La clave es el código del tipo de documento (database/seeders/TipoDocumentoSeeder.php) y es el `name` del campo.
    - El valor es el nombre que se muestra, o un array con `nombre`, `ayuda` (texto chico de abajo, opcional) y
      `modelo` (URL del formulario en blanco para descargar, opcional).
    - `titulo`: encabezado de la sección ("Documentos"); `:titulo="false"` lo saca cuando la vista ya tiene el suyo.
    - `formatos`: extensiones aceptadas. `max-kb`: tope de los PDF (el de las fotos sale de config/loteo.php).
    - La sección lleva `data-no-enviar`: los archivos no viajan con el resto del formulario (resources/js/lib/form.js).
    - El comportamiento está en resources/js/lib/documentos.js.
--}}
@props(['documentos', 'formatos' => '.pdf', 'maxKb' => 5120, 'titulo' => 'Documentos'])

@php
    $extensiones = collect(explode(',', $formatos))->map(fn ($e) => strtolower(trim($e, " .")));
    $aceptaPdf = $extensiones->contains('pdf');
    $aceptaFoto = $extensiones->intersect(['jpg', 'jpeg', 'png'])->isNotEmpty();
    $maxKbFoto = (int) config('loteo.documentos.foto_max_kb');
    $mb = fn (int $kb) => rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',').' MB';

    $requisitos = collect([
        $aceptaPdf ? 'PDF de hasta '.$mb($maxKb) : null,
        $aceptaFoto ? 'foto JPG/PNG de hasta '.$mb($maxKbFoto) : null,
    ])->filter()->join(', o ');
@endphp

<section class="space-y-3" data-no-enviar>
    @if ($titulo)
        <h3 class="text-lg font-semibold text-slate-800">{{ $titulo }}</h3>
    @endif

    <ul class="space-y-3">
        @foreach ($documentos as $codigo => $documento)
            @php
                ['nombre' => $nombre, 'ayuda' => $ayuda, 'modelo' => $modelo] = (is_array($documento) ? $documento : ['nombre' => $documento]) + ['ayuda' => null, 'modelo' => null];
                $id = 'doc_'.$codigo;
            @endphp

            <li data-documento class="rounded-xl border border-slate-200 p-4">
                <p class="font-medium text-slate-800">{{ $nombre }}</p>
                <p class="mt-0.5 text-xs text-slate-500">
                    @if ($ayuda){{ $ayuda }} · @endif{{ ucfirst($requisitos) }}.
                </p>
                @if ($modelo)
                    <a href="{{ $modelo }}" download class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-brand underline underline-offset-2 hover:text-brand-strong">
                        <svg class="size-4" aria-hidden="true" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z"/><path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z"/></svg>
                        Descargar el formulario para completar
                    </a>
                @endif

                <input id="{{ $id }}" name="{{ $codigo }}" type="file" accept="{{ $formatos }}" class="peer sr-only"
                       data-documento-input data-max-kb-pdf="{{ $maxKb }}" data-max-kb-foto="{{ $maxKbFoto }}"
                       aria-describedby="{{ $codigo }}-error">

                {{-- Sin archivo: el recuadro punteado abre el selector (en el celular ofrece la cámara) --}}
                <label for="{{ $id }}" data-documento-vacio
                       class="mt-3 flex cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-slate-300 px-4 py-4 text-sm font-medium text-brand transition-colors hover:border-brand hover:bg-brand-soft/40 peer-focus-visible:border-brand peer-focus-visible:ring-2 peer-focus-visible:ring-brand/30">
                    <x-icons.document-plus class="h-5 w-5" />
                    <span>Elegir archivo{!! $aceptaFoto ? '<span class="sm:hidden"> o sacar foto</span>' : '' !!}</span>
                </label>

                {{-- Con archivo: nombre, tamaño y acciones --}}
                <div data-documento-elegido hidden
                     class="mt-3 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 peer-focus-visible:ring-2 peer-focus-visible:ring-brand/30">
                    <img data-documento-miniatura alt="" hidden class="h-10 w-10 shrink-0 rounded object-cover">
                    <x-icons.check-circle data-documento-icono class="h-6 w-6 shrink-0 text-emerald-600" />
                    <div class="min-w-0 flex-1">
                        <p data-documento-nombre class="truncate text-sm font-medium text-slate-800"></p>
                        <p data-documento-tamano class="text-xs text-slate-500"></p>
                    </div>
                    <label for="{{ $id }}" class="cursor-pointer text-sm font-medium text-brand underline hover:text-brand-strong">Cambiar</label>
                    <button type="button" data-documento-quitar class="text-sm text-slate-500 underline hover:text-red-600">Quitar</button>
                </div>

                <p data-error-for="{{ $codigo }}" id="{{ $codigo }}-error" role="alert" class="mt-2 text-xs text-red-600" hidden></p>
            </li>
        @endforeach
    </ul>
</section>
