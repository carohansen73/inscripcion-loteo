{{-- Sección "¿Qué trámite necesitás realizar?" de la home: una tarjeta por beca más la de seguimiento. --}}
@props([
    'scholarships',
])

@php
    // Período mostrado en las tarjetas. Pasa a salir de la convocatoria cuando exista (sprint 2).
    $period = '15/12/2026 — 15/03/2027';

    // Cómo se muestra cada beca, según su código.
    $cards = [
        'E' => [
            'tone' => 'brand',
            'image' => 'estudio.png',
            'tag' => 'Universitarios / Terciarios',
            'title' => 'Beca estudio',
            'description' => 'Apoyo económico para estudios superiores',
            'icon' => 'academic-cap',
        ],
        'T' => [
            'tone' => 'accent',
            'image' => 'transporte.png',
            'tag' => 'Todos los niveles',
            'title' => 'Beca transporte',
            'description' => 'Subsidio para movilidad al establecimiento',
            'icon' => 'truck',
        ],
    ];
@endphp

<x-ui.section tone="muted">
    <x-ui.section-heading
        title="¿Qué trámite necesitás realizar?"
        subtitle="Seleccioná la opción que corresponda a tu situación actual. El proceso es rápido y guiado paso a paso" />

    <div class="my-6 grid grid-cols-12 gap-4 px-12">
        @foreach ($scholarships as $scholarship)
            @continue(! isset($cards[$scholarship->code]))

            @php($card = $cards[$scholarship->code])

            <div class="col-span-12 sm:col-span-4">
                <x-ui.scholarship-card
                    :tone="$card['tone']"
                    :image="$card['image']"
                    :tag="$card['tag']"
                    :title="$card['title']"
                    :description="$card['description']"
                    :period="$period"
                    onclick="createInscription({{ $scholarship->id }})">
                    <x-slot:icon>
                        <x-dynamic-component :component="'icons.'.$card['icon']" class="w-28 h-28" />
                    </x-slot:icon>
                </x-ui.scholarship-card>
            </div>
        @endforeach

        <div class="col-span-12 sm:col-span-4">
            <x-ui.scholarship-card
                tone="neutral"
                image="seguimiento.png"
                tag="Becarios de estudio"
                title="Seguimiento académico"
                description="Control de rendimiento y continuidad"
                :period="$period">
                <x-slot:icon>
                    <x-icons.clipboard-check class="w-28 h-28" />
                </x-slot:icon>
            </x-ui.scholarship-card>
        </div>
    </div>
</x-ui.section>
