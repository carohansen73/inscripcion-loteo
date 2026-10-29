{{-- Dato con ícono circular (teléfono, email, etc.) para fondos oscuros. El ícono va en el slot. --}}
@props([
    'label',
    'value',
])

<div {{ $attributes->merge(['class' => 'flex items-center gap-4']) }}>
    <div class="w-10 h-10 rounded-full bg-neutral-900 border border-neutral-800 flex items-center justify-center shrink-0">
        {{ $slot }}
    </div>
    <div>
        <p class="text-xs text-neutral-500 mb-0.5">{{ $label }}</p>
        <p class="text-sm font-semibold text-neutral-200">{{ $value }}</p>
    </div>
</div>
