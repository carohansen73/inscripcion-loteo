@props(['paso', 'inscripcion' => null])

<div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-6">
    <div>
        @if ($paso->anterior())
            <x-ui.button
                :href="$inscripcion
                    ? route('admin.inscripciones.presencial.paso', [$inscripcion, $paso->anterior()])
                    : route('inscripcion.paso', $paso->anterior())"
                variant="outline">
                Anterior
            </x-ui.button>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if ($inscripcion)
            <button type="submit" name="accion" value="borrador"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                Guardar borrador
            </button>

            <button type="submit" name="accion" value="continuar"
                    class="rounded-lg bg-brand px-5 py-2 text-sm font-medium text-white hover:opacity-90 transition">
                {{ $paso->siguiente() ? 'Guardar y continuar' : 'Guardar y finalizar' }}
            </button>
        @elseif ($paso->siguiente())
            <x-ui.button :href="route('inscripcion.paso', $paso->siguiente())">Continuar</x-ui.button>
        @endif
    </div>
</div>
