{{--
    Crear o editar una convocatoria (la misma pantalla para las dos; `$convocatoria` es null al crear). El año se elige al
    crearla y después no se cambia. Las fechas son de la inscripción y del seguimiento de mitad de año (opcional).
    Dónde tocar: campos acá y en App\Http\Requests\Admin\SaveCallRequest (qué se valida); qué se hace al guardar, en
    App\Services\GestionDeConvocatoriasService.
--}}
@php
    $esNueva = $convocatoria === null;
    $formato = fn ($fecha) => $fecha?->format('Y-m-d\TH:i');
@endphp

<x-admin-layout :titulo="$esNueva ? 'Nueva convocatoria' : 'Editar convocatoria'">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Las fechas valen para <strong>Estudio y Transporte</strong>. Las horas son de Argentina. Los alumnos ven la última
        convocatoria que ya abrió, así que dos convocatorias no pueden pisarse.
    </p>

    @if (! $esNueva && $convocatoria->inscriptions_count > 0)
        <p class="mb-4 max-w-3xl rounded-2xl bg-amber-50 p-4 text-sm text-amber-900">
            Esta convocatoria ya tiene <strong>{{ $convocatoria->inscriptions_count }}</strong> {{ $convocatoria->inscriptions_count === 1 ? 'inscripción' : 'inscripciones' }}.
            Si <strong>adelantás el cierre</strong>, los borradores que no se enviaron quedan bloqueados; si lo <strong>retrasás</strong>, vuelven a poder editarse.
            Lo ya enviado no cambia.
        </p>
    @endif

    <form method="POST" action="{{ $esNueva ? route('admin.convocatorias.guardar') : route('admin.convocatorias.actualizar', $convocatoria) }}"
          class="max-w-2xl space-y-5 rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @unless ($esNueva)
            @method('PUT')
        @endunless

        @if ($errors->any())
            <p role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Revisá los datos marcados.</p>
        @endif

        <div class="grid gap-4 sm:grid-cols-[1fr_2fr]">
            <div>
                <label for="year" class="mb-1 block text-sm font-medium text-slate-700">Año</label>
                @if ($esNueva)
                    <x-ui.input id="year" name="year" type="number" :value="old('year', now()->year)" min="2020" max="2100" required />
                    @error('year') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                @else
                    <p class="rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-700">{{ $convocatoria->year }}</p>
                    <p class="mt-1 text-xs text-slate-500">No se cambia.</p>
                @endif
            </div>

            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                <x-ui.input id="name" name="name" :value="old('name', $convocatoria?->name ?? 'Becas Municipales '.now()->year)" maxlength="100" required />
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <fieldset class="space-y-3">
            <legend class="text-sm font-semibold text-slate-800">Inscripción</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="opens_at" class="mb-1 block text-sm font-medium text-slate-700">Abre</label>
                    <x-ui.input id="opens_at" name="opens_at" type="datetime-local" :value="old('opens_at', $formato($convocatoria?->opens_at))" required />
                    @error('opens_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="closes_at" class="mb-1 block text-sm font-medium text-slate-700">Cierra</label>
                    <x-ui.input id="closes_at" name="closes_at" type="datetime-local" :value="old('closes_at', $formato($convocatoria?->closes_at))" required />
                    @error('closes_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="text-sm font-semibold text-slate-800">Seguimiento de mitad de año <span class="font-normal text-slate-500">(solo Estudio, opcional)</span></legend>
            <p class="text-xs text-slate-500">Tiene que abrir después de que cierra la inscripción. Sin fechas, el seguimiento está cerrado. Se cargan las dos o ninguna.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="follow_up_opens_at" class="mb-1 block text-sm font-medium text-slate-700">Abre</label>
                    <x-ui.input id="follow_up_opens_at" name="follow_up_opens_at" type="datetime-local" :value="old('follow_up_opens_at', $formato($convocatoria?->follow_up_opens_at))" />
                    @error('follow_up_opens_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="follow_up_closes_at" class="mb-1 block text-sm font-medium text-slate-700">Cierra</label>
                    <x-ui.input id="follow_up_closes_at" name="follow_up_closes_at" type="datetime-local" :value="old('follow_up_closes_at', $formato($convocatoria?->follow_up_closes_at))" />
                    @error('follow_up_closes_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>

        <div class="flex items-center gap-2 pt-2">
            <x-ui.button type="submit">{{ $esNueva ? 'Crear convocatoria' : 'Guardar fechas' }}</x-ui.button>
            <a href="{{ route('admin.convocatorias.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
        </div>
    </form>
</x-admin-layout>
