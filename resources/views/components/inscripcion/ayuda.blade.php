{{--
    Cuadro informativo de un paso. Uso:  <x-inscripcion.ayuda titulo="..."> texto </x-inscripcion.ayuda>
    Los datos que muestra salen del pliego: si cambia, hay que revisarlos.
--}}
@props(['titulo'])

<aside {{ $attributes->merge(['class' => 'mt-6 flex gap-3 rounded-xl bg-blue-50 p-4 text-sm text-slate-700']) }}>
    <x-icons.informacion class="size-5 shrink-0 text-brand" />
    <div class="space-y-2">
        <p class="font-semibold text-slate-800">{{ $titulo }}</p>
        {{ $slot }}
    </div>
</aside>
