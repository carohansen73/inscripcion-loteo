{{-- Título de sección centrado, con subtítulo opcional y la línea de acento. --}}
@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'max-w-5xl mx-auto text-center px-5 py-4']) }}>
    <h2 class="font-display text-3xl font-black text-slate-800 mb-3">{{ $title }}</h2>

    @if ($subtitle)
        <p class="text-slate-600 mb-6">{{ $subtitle }}</p>
    @endif

    <div class="w-20 h-1 bg-brand mx-auto rounded-full"></div>
</div>
