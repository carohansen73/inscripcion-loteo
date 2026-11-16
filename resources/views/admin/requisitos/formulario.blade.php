{{--
    Agregar o editar un requisito de documento (la misma pantalla para las dos; `$requisito` es null al agregar).
    Al agregar se elige el documento y "a quién y en qué paso": solo aparecen las combinaciones que el formulario del
    alumno realmente tiene. Al editar, a quién y en qué paso no se cambian (para moverlo, eliminar y agregar de nuevo).
    Dónde tocar: campos acá y en App\Http\Requests\Admin\SaveRequirementRequest; qué se hace al guardar, en
    App\Services\GestionDeRequisitosService.
--}}
@php
    $esNuevo = $requisito === null;
@endphp

<x-admin-layout :titulo="$esNuevo ? 'Agregar requisito' : 'Editar requisito'">
    @unless ($esNuevo)
        <div class="mb-4 max-w-2xl rounded-2xl bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Requisito</p>
            <p class="text-base font-semibold text-slate-800">{{ $descripcion }}</p>
            <p class="mt-1 text-xs text-slate-500">Documento, persona y paso no se cambian. Para moverlo, eliminá este y agregá uno nuevo.</p>
        </div>
    @endunless

    <form method="POST" action="{{ $esNuevo ? route('admin.requisitos.guardar') : route('admin.requisitos.actualizar', $requisito) }}"
          class="max-w-2xl space-y-5 rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @unless ($esNuevo)
            @method('PUT')
        @endunless

        @if ($esNuevo)
            <div>
                <label for="document_type_id" class="mb-1 block text-sm font-medium text-slate-700">Documento</label>
                <x-ui.select id="document_type_id" name="document_type_id" required>
                    <option value="">Elegí un documento</option>
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->id }}" @selected((int) old('document_type_id') === $tipo->id)>{{ $tipo->name }}</option>
                    @endforeach
                </x-ui.select>
                <p class="mt-1 text-xs text-slate-500">¿No está? Primero agregalo en <a href="{{ route('admin.requisitos.tipos.nuevo') }}" class="font-medium text-brand-strong hover:underline">Tipos de documento</a>.</p>
                @error('document_type_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="lugar" class="mb-1 block text-sm font-medium text-slate-700">A quién se le pide y en qué paso</label>
                <x-ui.select id="lugar" name="lugar" required>
                    <option value="">Elegí a quién y en qué paso</option>
                    @foreach ($becas as $beca)
                        <optgroup label="{{ $beca->label() }}">
                            @foreach ($beca->lugaresParaDocumentos() as $lugar)
                                @php($valor = $beca->value.'|'.$lugar['sujeto']->value.'|'.$lugar['paso']->value)
                                <option value="{{ $valor }}" @selected(old('lugar') === $valor)>{{ $lugar['sujeto']->label() }} · paso «{{ $lugar['paso']->label() }}»</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-ui.select>
                <p class="mt-1 text-xs text-slate-500">Solo se ofrecen los lugares que el formulario tiene. "Hijo" se pide por cada hijo que el alumno cargó.</p>
                @error('lugar') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="flex items-start gap-3">
            <input type="hidden" name="is_required" value="0">
            <input type="checkbox" id="is_required" name="is_required" value="1" @checked(old('is_required', $requisito?->is_required ?? true))
                   class="mt-1 h-4 w-4 rounded border-slate-300 text-brand-strong focus:ring-brand">
            <label for="is_required">
                <span class="block text-sm font-medium text-slate-800">Obligatorio</span>
                <span class="block text-xs text-slate-500">Si está tildado, el alumno no puede enviar la inscripción sin este documento.</span>
            </label>
        </div>

        <div class="max-w-sm">
            <label for="applies_to" class="mb-1 block text-sm font-medium text-slate-700">Cuándo se pide</label>
            <x-ui.select id="applies_to" name="applies_to">
                @foreach ($cuando as $opcion)
                    <option value="{{ $opcion->value }}" @selected(old('applies_to', $requisito?->applies_to->value ?? 'siempre') === $opcion->value)>
                        {{ $opcion->value === 'renovacion' ? 'Solo en la renovación' : 'Siempre' }}
                    </option>
                @endforeach
            </x-ui.select>
            <p class="mt-1 text-xs text-slate-500">"Solo en la renovación": se pide únicamente si el alumno ya tuvo una beca aprobada en otra convocatoria.</p>
            @error('applies_to') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="help_text" class="mb-1 block text-sm font-medium text-slate-700">Texto de ayuda <span class="font-normal text-slate-500">(opcional)</span></label>
            <x-ui.textarea id="help_text" name="help_text" rows="3" maxlength="500">{{ old('help_text', $requisito?->help_text) }}</x-ui.textarea>
            <p class="mt-1 text-xs text-slate-500">Se muestra al alumno junto al documento. Por ejemplo, qué es lo que tiene que subir.</p>
            @error('help_text') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="max-w-xs">
            <label for="sort" class="mb-1 block text-sm font-medium text-slate-700">Orden</label>
            <x-ui.input id="sort" name="sort" type="number" min="0" max="65535" :value="old('sort', $requisito?->sort)" placeholder="Al final" />
            <p class="mt-1 text-xs text-slate-500">Dentro de cada paso va primero el número más bajo.</p>
            @error('sort') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2 pt-2">
            <x-ui.button type="submit">{{ $esNuevo ? 'Agregar' : 'Guardar' }}</x-ui.button>
            <a href="{{ route('admin.requisitos.index', ['beca' => $requisito?->scholarship->code]) }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
        </div>
    </form>
</x-admin-layout>
