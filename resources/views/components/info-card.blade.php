{{-- Tarjeta informativa de la home. `icono` es el nombre de un componente de components/icons. --}}
@props([
    'icono',
    'title',
])

<div {{ $attributes->class('rounded-2xl p-6 bg-slate-50 border-l-4 border-blue-300 ring-1 ring-slate-200 hover:shadow-lg') }}>
    <span class="grid h-11 w-11 place-items-center rounded-full bg-brand-soft text-brand-strong">
        <x-dynamic-component :component="'icons.'.$icono" class="h-6 w-6" />
    </span>

    <h3 class="text-xl font-semibold text-slate-800 mt-4 mb-2">{{ $title }}</h3>

    <div class="text-sm text-slate-600">{{ $slot }}</div>
</div>
