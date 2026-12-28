{{-- Botones al pie de cada paso. Por ahora solo navegan: cuando se guarde, "Continuar" pasa a ser el envío del formulario. --}}
@props(['paso'])

<div class="flex flex-wrap justify-between gap-3 border-t border-slate-200 pt-6">
    <div>
        @if ($paso->anterior())
            <x-ui.button :href="route('inscripcion.paso', $paso->anterior())" variant="outline">Anterior</x-ui.button>
        @endif
    </div>
    @if ($paso->siguiente())
        <x-ui.button :href="route('inscripcion.paso', $paso->siguiente())">Continuar</x-ui.button>
    @endif
</div>
