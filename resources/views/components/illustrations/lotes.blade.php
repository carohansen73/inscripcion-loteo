{{-- Ilustración del hero: una casa y los lotes. Decorativa. --}}
<svg {{ $attributes->merge(['width' => 520, 'height' => 390]) }} viewBox="0 0 520 390" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    {{-- Sol --}}
    <circle cx="430" cy="70" r="34" fill="#fbbf24"/>

    {{-- Terreno dividido en lotes --}}
    <path d="M60 270 H460 L510 370 H10 Z" fill="#dcfce7"/>
    <g stroke="#86efac" stroke-width="3" fill="none">
        <path d="M160 270 L135 370 M260 270 V370 M360 270 L385 370 M35 320 H485"/>
    </g>

    {{-- Casa --}}
    <rect x="165" y="160" width="190" height="135" fill="#ffffff" stroke="#bedbff" stroke-width="3"/>
    <path d="M145 170 L260 80 L375 170 Z" fill="#1447e6"/>
    <rect x="315" y="95" width="24" height="45" fill="#193cb8"/>
    <rect x="238" y="220" width="46" height="75" rx="4" fill="#00bcff"/>
    <rect x="185" y="195" width="36" height="36" rx="4" fill="#8ec5ff"/>
    <rect x="300" y="195" width="36" height="36" rx="4" fill="#8ec5ff"/>

    {{-- Árbol --}}
    <rect x="98" y="235" width="10" height="55" fill="#a16207"/>
    <circle cx="103" cy="215" r="36" fill="#4ade80"/>

    {{-- Estaca del lote --}}
    <rect x="420" y="265" width="8" height="55" fill="#94a3b8"/>
    <path d="M428 265 H470 L458 277 L470 289 H428 Z" fill="#00bcff"/>
</svg>
