{{-- Dato con ícono circular (teléfono, email, etc.) para fondos oscuros. El ícono va en el slot. --}}
@props([
    'label',
    'value',
    'href' => null,
])

<div {{ $attributes->merge(['class' => 'flex items-center gap-4']) }}>
    <div class="w-10 h-10 rounded-full bg-blue-950 border border-blue-900 flex items-center justify-center shrink-0">
        {{ $slot }}
    </div>
    {{-- min-w-0 y break-words: un mail largo se parte en vez de salirse de la pantalla en celular. --}}
    <div class="min-w-0">
        <p class="text-xs text-blue-300 mb-0.5">{{ $label }}</p>
        @if ($href)
            <a href="{{ $href }}" target="_blank" rel="noopener" class="block text-sm font-semibold text-blue-100 underline underline-offset-4 break-words hover:text-white">{{ $value }}</a>
        @else
            <p class="text-sm font-semibold text-blue-100 break-words">{{ $value }}</p>
        @endif
    </div>
</div>
