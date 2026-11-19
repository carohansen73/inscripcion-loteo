{{--
    Sección "Documentos" de un paso. Va DENTRO del formulario del paso, antes de los botones.
    La lista se carga y se maneja desde el navegador con resources/js/lib/documentos.js
    (API: /api/inscription/documents). Qué documentos se piden en cada paso lo decide el servidor
    (DocumentosService); acá solo se dice de qué paso es la sección.

    Uso:  <x-inscripcion.documentos paso="estudios" />

    Elegir un archivo no lo sube: se sube al tocar "Guardar y continuar" del paso, después de guardar los datos.

    `data-no-enviar`: lo que hay acá adentro no viaja con los datos del paso (cada archivo se envía aparte, después de guardar).
--}}
@props(['paso'])

<section class="space-y-4" data-documentos data-no-enviar data-paso="{{ $paso }}"
         data-url-api="{{ route('api.documents.index') }}">
    <h2 class="text-lg font-semibold text-slate-800">Documentos</h2>
    <p class="text-sm text-slate-600">Elegí los archivos; se suben cuando tocás "Guardar y continuar".</p>

    <p data-sin-documentos class="text-sm text-slate-500" role="status">Cargando documentos...</p>

    <ul data-lista-documentos class="space-y-3"></ul>

    <template data-plantilla-documento>
        <li class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-start justify-between gap-3">
                <p class="font-medium text-slate-800">
                    <span data-nombre></span>
                    <span data-obligatorio class="text-brand" aria-label="obligatorio">*</span>
                    <span data-opcional class="text-sm font-normal text-slate-500">(opcional)</span>
                </p>
                {{-- Aprobado (verde), Rechazado (rojo) o En revisión: lo pinta pintarEtiquetaDeEstado (lib/documentos.js). --}}
                <span data-etiqueta-estado hidden></span>
            </div>
            <p data-persona class="text-sm text-slate-600"></p>
            <p data-ayuda class="text-xs text-slate-500"></p>
            <p data-formatos class="text-xs text-slate-500"></p>

            <p data-estado class="mt-2 text-sm text-slate-600"></p>

            <div class="mt-3 flex flex-wrap items-center gap-4">
                <label data-etiqueta-subir
                       class="inline-flex cursor-pointer items-center rounded-lg border border-brand px-4 py-2 text-sm font-medium text-brand hover:bg-slate-50 focus-within:ring-2 focus-within:ring-brand">
                    <span data-texto-subir>Subir archivo</span>
                    <input type="file" class="sr-only">
                </label>

                <a data-ver target="_blank" rel="noopener" class="text-sm text-brand underline">Ver</a>

                <button type="button" data-quitar
                        class="text-sm text-slate-500 underline hover:text-red-600 cursor-pointer">Quitar</button>
            </div>

            <p data-error role="alert" class="mt-2 text-xs text-red-600" hidden></p>
        </li>
    </template>
</section>
