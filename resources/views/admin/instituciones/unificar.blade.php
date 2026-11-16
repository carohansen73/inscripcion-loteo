{{--
    Unificar una institución repetida con otra: todas las inscripciones que tienen elegida la repetida pasan a la que se
    elige acá y la repetida se elimina. No se puede deshacer. La elegida tiene que estar activa.
    Dónde tocar: las reglas, en App\Services\GestionDeInstitucionesService::unificar.
--}}
<x-admin-layout titulo="Unificar institución">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Usalo cuando una institución quedó repetida (por ejemplo, un alumno la escribió con "Otra" y ya existía con otro nombre).
        Elegís con cuál se queda; <strong>esta se elimina</strong>.
    </p>

    <div class="mb-4 max-w-2xl rounded-2xl bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">La repetida (se elimina)</p>
        <p class="text-base font-semibold text-slate-800">{{ $institucion->name }}</p>
        <p class="text-sm text-slate-500">La tienen elegida {{ $inscripciones }} {{ $inscripciones === 1 ? 'inscripción' : 'inscripciones' }}.</p>
    </div>

    @if ($errors->any())
        <p role="alert" class="mb-4 max-w-2xl rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    @if ($candidatas->isEmpty())
        <p class="max-w-2xl rounded-2xl bg-amber-50 p-4 text-sm text-amber-900">No hay otra institución activa con la cual unificarla.</p>
    @else
        <form method="POST" action="{{ route('admin.instituciones.unificar.guardar', $institucion) }}" class="max-w-2xl space-y-4 rounded-2xl bg-white p-6 shadow-sm"
              onsubmit="return confirm('¿Unificar? Las inscripciones pasan a la institución elegida y esta se elimina. No se puede deshacer.')">
            @csrf

            <div>
                <label for="destino_id" class="mb-1 block text-sm font-medium text-slate-700">Se queda con</label>
                <x-ui.select id="destino_id" name="destino_id" required>
                    <option value="">Elegí una institución</option>
                    @foreach ($candidatas as $candidata)
                        <option value="{{ $candidata->id }}" @selected((int) old('destino_id') === $candidata->id)>{{ $candidata->name }}</option>
                    @endforeach
                </x-ui.select>
                @error('destino_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-2 pt-2">
                <x-ui.button type="submit">Unificar</x-ui.button>
                <a href="{{ route('admin.instituciones.index') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
            </div>
        </form>
    @endif
</x-admin-layout>
