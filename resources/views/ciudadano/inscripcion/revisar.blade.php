<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="mt-2 text-slate-600">Antes de enviar, controlá que esté todo completo. Una vez enviada, no vas a poder modificarla hasta que la revisemos.</p>

        <ul class="mt-8 space-y-3">
            @foreach (\App\Enums\PasoInscripcion::cases() as $item)
                @continue($item === $paso)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 p-4">
                    <p class="font-medium text-slate-800">{{ $item->titulo() }}</p>
                    <a href="{{ route('inscripcion.paso', $item) }}" class="text-sm font-medium text-brand underline">Ir a este paso</a>
                </li>
            @endforeach
        </ul>

        <label class="mt-6 flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" class="mt-0.5 rounded border-slate-300 text-brand">
            Leí y acepto el Pliego de Bases y Condiciones.
        </label>

        <div class="mt-8 flex flex-wrap justify-between gap-3">
            <x-ui.button :href="route('inscripcion.paso', $paso->anterior())" variant="outline">← Anterior</x-ui.button>
            <x-ui.button type="button" disabled>Enviar inscripción</x-ui.button>
        </div>
    </x-inscripcion.marco>
</x-app-layout>
