{{-- Sección "¿Qué trámite necesitás realizar?": una tarjeta por beca más la del seguimiento. --}}
{{-- `cards`: lista de App\Support\HomeCard (la arma App\Services\HomeCardsService). Presentación en config/becas.php. --}}
@props([
    'cards',
])

<x-ui.section tone="muted" id="tramites">
    <x-ui.section-heading
        title="¿Qué trámite necesitás realizar?"
        subtitle="Seleccioná la opción que corresponda a tu situación actual. El proceso es rápido y guiado paso a paso" />

    <div class="my-6 grid grid-cols-12 gap-4 px-5 sm:px-12">
        @foreach ($cards as $card)
            @php($look = config('becas.cards.'.$card->key))

            <div class="col-span-12 sm:col-span-4">
                <x-ui.scholarship-card
                    :tone="$look['tone']"
                    :image="$look['image']"
                    :tag="$look['tag']"
                    :title="$look['title']"
                    :description="$look['description']"
                    :period="$card->period"
                    :status="$card->status?->label()"
                    :status-tone="$card->status?->tone() ?? 'neutral'"
                    :action-label="$card->actionLabel"
                    :action-url="$card->actionUrl"
                    :action-method="$card->actionMethod"
                    :withdraw-url="$card->withdrawUrl"
                    :note="$card->note"
                    :observation="$card->observation">
                    <x-slot:icon>
                        <x-dynamic-component :component="'icons.'.$look['icon']" class="w-28 h-28" />
                    </x-slot:icon>
                </x-ui.scholarship-card>
            </div>
        @endforeach
    </div>
</x-ui.section>
