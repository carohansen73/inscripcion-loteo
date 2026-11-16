{{--
    Agregar o editar un tipo de documento (la misma pantalla para las dos; `$tipo` es null al agregar). "Cuándo se sube"
    se elige al agregar y no se cambia después: cambiarlo con documentos ya subidos los dejaría mal asociados. El código
    se arma solo a partir del nombre. El tamaño máximo vale para los PDF; las fotos se achican solas.
    Dónde tocar: campos acá y en App\Http\Requests\Admin\SaveDocumentTypeRequest; qué se hace al guardar, en
    App\Services\GestionDeTiposDeDocumentoService.
--}}
@php
    $esNuevo = $tipo === null;
    $formatosElegidos = old('formats', $esNuevo ? ['pdf', 'jpg', 'png'] : $servicio->formatosElegidos($tipo));
    $maximoMb = old('max_mb', $esNuevo ? 5 : (int) round($tipo->max_kb / 1024));
@endphp

<x-admin-layout :titulo="$esNuevo ? 'Agregar tipo de documento' : 'Editar tipo de documento'">
    <form method="POST" action="{{ $esNuevo ? route('admin.requisitos.tipos.guardar') : route('admin.requisitos.tipos.actualizar', $tipo) }}"
          class="max-w-2xl space-y-5 rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @unless ($esNuevo)
            @method('PUT')
        @endunless

        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
            <x-ui.input id="name" name="name" :value="old('name', $tipo?->name)" maxlength="255" required />
            <p class="mt-1 text-xs text-slate-500">Es lo que ve el alumno. Por ejemplo, "Certificado de discapacidad".</p>
            @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Descripción <span class="font-normal text-slate-500">(opcional)</span></label>
            <x-ui.textarea id="description" name="description" rows="2" maxlength="500">{{ old('description', $tipo?->description) }}</x-ui.textarea>
            @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        @if ($esNuevo)
            <fieldset>
                <legend class="mb-1 text-sm font-medium text-slate-700">Cuándo se sube</legend>
                <div class="space-y-2">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="radio" name="owner" value="inscripcion" @checked(old('owner', 'inscripcion') === 'inscripcion') class="mt-1 h-4 w-4 border-slate-300 text-brand-strong focus:ring-brand">
                        <span><span class="block font-medium text-slate-800">Cada año</span><span class="block text-xs text-slate-500">Constancias, recibos: se piden de nuevo en cada inscripción.</span></span>
                    </label>
                    <label class="flex items-start gap-3 text-sm">
                        <input type="radio" name="owner" value="persona" @checked(old('owner') === 'persona') class="mt-1 h-4 w-4 border-slate-300 text-brand-strong focus:ring-brand">
                        <span><span class="block font-medium text-slate-800">Una sola vez</span><span class="block text-xs text-slate-500">DNI, plan de estudios: se sube una vez y vale para los años siguientes.</span></span>
                    </label>
                </div>
                <p class="mt-1 text-xs text-slate-500">Después de agregarlo no se puede cambiar.</p>
                @error('owner') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </fieldset>
        @else
            <div>
                <p class="mb-1 text-sm font-medium text-slate-700">Cuándo se sube</p>
                <p class="rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-700">{{ $tipo->owner->value === 'persona' ? 'Una sola vez (vale para los años siguientes)' : 'Cada año' }}</p>
                <p class="mt-1 text-xs text-slate-500">No se cambia. Código interno: {{ $tipo->code }}.</p>
            </div>
        @endif

        <fieldset>
            <legend class="mb-1 text-sm font-medium text-slate-700">Formatos que se aceptan</legend>
            <div class="flex flex-wrap gap-4">
                @foreach (['pdf' => 'PDF', 'jpg' => 'JPG (foto)', 'png' => 'PNG (foto)'] as $formato => $etiqueta)
                    <label class="flex items-center gap-2 text-sm text-slate-800">
                        <input type="checkbox" name="formats[]" value="{{ $formato }}" @checked(in_array($formato, $formatosElegidos, true)) class="h-4 w-4 rounded border-slate-300 text-brand-strong focus:ring-brand">
                        {{ $etiqueta }}
                    </label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-slate-500">Las fotos se achican y se guardan sin los datos de ubicación.</p>
            @error('formats') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            @error('formats.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </fieldset>

        <div class="max-w-xs">
            <label for="max_mb" class="mb-1 block text-sm font-medium text-slate-700">Tamaño máximo del PDF (MB)</label>
            <x-ui.input id="max_mb" name="max_mb" type="number" min="1" max="{{ \App\Services\GestionDeTiposDeDocumentoService::PDF_MAX_MB }}" :value="$maximoMb" required />
            @error('max_mb') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2 pt-2">
            <x-ui.button type="submit">{{ $esNuevo ? 'Agregar' : 'Guardar' }}</x-ui.button>
            <a href="{{ route('admin.requisitos.tipos.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
        </div>
    </form>
</x-admin-layout>
