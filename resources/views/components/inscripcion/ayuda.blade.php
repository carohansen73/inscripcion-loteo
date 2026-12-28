{{--
    Cuadro informativo de un paso. Uso:  <x-inscripcion.ayuda titulo="..."> texto </x-inscripcion.ayuda>
    Los datos que muestra salen del pliego: si cambia, hay que revisarlos.
--}}
@props(['titulo'])

<aside {{ $attributes->merge(['class' => 'flex gap-3 rounded-2xl bg-blue-100/60 p-5 text-sm leading-relaxed text-slate-700']) }}>
    <x-icons.informacion class="size-5 shrink-0 text-brand" />
    <div class="space-y-2">
        <p class="font-display text-base font-bold text-secondary">{{ $titulo }}</p>
        {{ $slot }}
    </div>
</aside>
