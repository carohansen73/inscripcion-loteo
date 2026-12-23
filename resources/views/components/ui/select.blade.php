{{-- Lista desplegable con el mismo aspecto que x-ui.input. Las opciones van en el slot. --}}
<select {{ $attributes->merge(['class' => 'w-full text-sm rounded-xl px-4 py-3 bg-white border border-slate-300 text-slate-800 focus:outline-none focus:border-brand transition-colors']) }}>
    {{ $slot }}
</select>
