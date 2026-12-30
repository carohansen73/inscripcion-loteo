{{--
    Paso Revisar y enviar (resources/js/pages/revisar.js).
    - Cada paso muestra lo que falta; "Enviar inscripción" se habilita con todo completo y el pliego aceptado.
    - El texto del pliego va en la ventana <dialog>. Todavía falta cargarlo.
--}}
<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="text-slate-600">
            Antes de enviar, controlá que esté todo completo. Una vez enviada, no vas a poder modificarla hasta que la revisemos.
        </p>

        <x-slot:ayuda>
            <x-inscripcion.ayuda titulo="Qué pasa después de enviar">
                <ul class="list-disc space-y-1 pl-5">
                    <li>Se te asigna un número de inscripción, que te va a identificar en todo el proceso.</li>
                    <li>La oficina evalúa la documentación y puede pedirte más información.</li>
                    <li>Quienes resulten aprobados figuran en el listado para el sorteo ante escribano.</li>
                </ul>
            </x-inscripcion.ayuda>
        </x-slot:ayuda>

        <ul class="mt-8 space-y-3">
            @foreach (\App\Enums\PasoInscripcion::cases() as $item)
                @continue($item === $paso)
                <li data-paso="{{ $item->value }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border-2 border-dashed border-blue-300 p-4">
                    <span class="w-6 font-display text-2xl font-extrabold text-brand" aria-hidden="true">{{ $item->numero() }}</span>
                    <p class="flex-1 font-semibold text-secondary">{{ $item->titulo() }}</p>
                    <span data-estado class="text-sm font-medium"></span>
                    <a href="{{ route('inscripcion.paso', $item) }}" class="text-sm font-medium text-brand underline">Ir a este paso</a>
                    <ul data-faltantes class="w-full list-disc space-y-1 pl-14 text-sm text-slate-600 empty:hidden"></ul>
                </li>
            @endforeach
        </ul>

        <form novalidate class="mt-8 space-y-6" data-revisar data-siguiente="{{ route('panel') }}">
            <p data-form-message role="alert" hidden class="rounded-lg p-3 text-sm"></p>

            <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                <input id="acepta_pliego" type="checkbox" name="acepta_pliego" value="1" class="mt-0.5 size-4 rounded border-slate-300 text-brand focus:ring-brand">
                <p>
                    <label for="acepta_pliego">Leí y acepto el</label>
                    <button type="button" data-pliego-abrir class="cursor-pointer font-medium text-brand underline underline-offset-2 hover:text-brand-strong">Pliego de Bases y Condiciones</button>.
                </p>
            </div>

            <div class="flex flex-wrap justify-between gap-3 border-t border-slate-200 pt-6">
                <x-ui.button :href="route('inscripcion.paso', $paso->anterior())" variant="outline">Anterior</x-ui.button>
                <x-ui.button type="submit" data-enviar disabled class="disabled:cursor-not-allowed disabled:opacity-50">Enviar inscripción</x-ui.button>
            </div>
            <p class="text-right text-xs text-slate-500">Para enviar tenés que completar todos los pasos y aceptar el pliego.</p>
        </form>

        <dialog data-pliego aria-labelledby="pliego-titulo" class="m-auto w-[min(40rem,calc(100vw-2rem))] rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/60">
            <div class="space-y-4 p-6">
                <h2 id="pliego-titulo" class="text-lg font-semibold text-slate-800">Pliego de Bases y Condiciones</h2>
                <p class="text-slate-600">Pendiente.</p>
                <div class="flex justify-end">
                    <x-ui.button type="button" data-pliego-cerrar>Cerrar</x-ui.button>
                </div>
            </div>
        </dialog>
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/revisar.js')
    @endpush
</x-app-layout>
