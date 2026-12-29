{{-- Botones al pie de cada paso. Por ahora solo navegan: cuando se guarde, "Continuar" pasa a ser el envío del formulario. --}}
@props(['paso', 'guardar' => false])

<div class="flex flex-wrap justify-between gap-3 border-t border-slate-200 pt-6">
    <div>
        @if ($paso->anterior())
            <x-ui.button :href="route('inscripcion.paso', $paso->anterior())" variant="outline">Anterior</x-ui.button>
        @endif
    </div>
    @if ($guardar)
        {{-- El paso se guarda: "Continuar" envía el formulario y el JavaScript de la pantalla avanza. --}}
        <x-ui.button type="submit" data-action="guardar">Guardar y continuar</x-ui.button>
    @elseif ($paso->siguiente())
        <x-ui.button :href="route('inscripcion.paso', $paso->siguiente())">Continuar</x-ui.button>
    @endif
</div>
