{{-- Ventana para confirmar que se quita algo. Va dentro del formulario; el botón que confirma se pasa en `accion`. --}}
@props(['titulo', 'accion'])

<dialog aria-label="{{ $titulo }}" onclick="if (event.target === this) this.close()"
        {{ $attributes->merge(['class' => 'm-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-xs']) }}>
    <div class="p-6 text-left">
        <div class="flex items-start gap-3.5">
            <div aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-100 font-semibold text-red-700">!</div>
            <div class="min-w-0 flex-1">
                <p class="text-base font-semibold text-slate-900">{{ $titulo }}</p>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $slot }}</p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2.5">
            <button type="button" autofocus onclick="this.closest('dialog').close()"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Cancelar</button>
            <button {{ $accion->attributes->merge(['type' => 'button', 'class' => 'rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700']) }}>{{ $accion }}</button>
        </div>
    </div>
</dialog>
