{{--
    Sección "Documentos" de un paso: un selector de archivo por documento. Todavía no sube nada.

    Uso:  <x-inscripcion.documentos :documentos="['dni_frente' => 'DNI (frente)']" />
    La clave es el código del tipo de documento (database/seeders/TipoDocumentoSeeder.php).
--}}
@props(['documentos', 'formatos' => '.pdf'])

<section class="space-y-3">
    <h3 class="text-lg font-semibold text-slate-800">Documentos</h3>

    <ul class="space-y-3">
        @foreach ($documentos as $codigo => $nombre)
            <li class="rounded-xl border border-slate-200 p-4">
                <label for="doc_{{ $codigo }}" class="block font-medium text-slate-800">{{ $nombre }}</label>
                <input id="doc_{{ $codigo }}" type="file" accept="{{ $formatos }}"
                       class="mt-2 block w-full text-sm text-slate-600 file:!ms-0 file:!me-4 file:cursor-pointer file:rounded-lg file:border file:border-brand file:bg-white file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand">
            </li>
        @endforeach
    </ul>
</section>
