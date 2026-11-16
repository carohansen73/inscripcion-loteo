{{--
    Agregar o editar una institución (la misma pantalla para las dos; `$institucion` es null al agregar). El orden es el
    del desplegable de los alumnos (primero el número más bajo); sin orden, va al final. El nombre no puede repetirse
    (no se distinguen mayúsculas ni tildes): si es la misma, se unifican desde el listado.
    Dónde tocar: campos acá y en App\Http\Requests\Admin\SaveInstitutionRequest; qué se hace al guardar, en
    App\Services\GestionDeInstitucionesService.
--}}
@php
    $esNueva = $institucion === null;
@endphp

<x-admin-layout :titulo="$esNueva ? 'Agregar institución' : 'Editar institución'">
    @unless ($esNueva)
        @if ($inscripciones > 0)
            <p class="mb-4 max-w-3xl rounded-2xl bg-amber-50 p-4 text-sm text-amber-900">
                La tienen elegida <strong>{{ $inscripciones }}</strong> {{ $inscripciones === 1 ? 'inscripción' : 'inscripciones' }}. Si cambiás el nombre, se ve el nuevo en todas.
                Si la desactivás, ya no se ofrece a los alumnos nuevos pero esas inscripciones la conservan.
            </p>
        @endif
    @endunless

    <form method="POST" action="{{ $esNueva ? route('admin.instituciones.guardar') : route('admin.instituciones.actualizar', $institucion) }}"
          class="max-w-2xl space-y-5 rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @unless ($esNueva)
            @method('PUT')
        @endunless

        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
            <x-ui.input id="name" name="name" :value="old('name', $institucion?->name)" maxlength="255" required />
            @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="max-w-xs">
            <label for="sort" class="mb-1 block text-sm font-medium text-slate-700">Orden</label>
            <x-ui.input id="sort" name="sort" type="number" min="0" max="65535" :value="old('sort', $institucion?->sort)" placeholder="Al final" />
            <p class="mt-1 text-xs text-slate-500">En el desplegable de los alumnos va primero el número más bajo.{{ $esNueva ? ' Si lo dejás vacío, va al final.' : '' }}</p>
            @error('sort') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-start gap-3">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $institucion?->is_active ?? true))
                   class="mt-1 h-4 w-4 rounded border-slate-300 text-brand-strong focus:ring-brand">
            <label for="is_active">
                <span class="block text-sm font-medium text-slate-800">Activa</span>
                <span class="block text-xs text-slate-500">Si la desactivás, no se ofrece a los alumnos nuevos.</span>
            </label>
        </div>

        <div class="flex items-center gap-2 pt-2">
            <x-ui.button type="submit">{{ $esNueva ? 'Agregar' : 'Guardar' }}</x-ui.button>
            <a href="{{ route('admin.instituciones.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
        </div>
    </form>
</x-admin-layout>
