{{-- 503: sitio en mantenimiento (php artisan down). --}}
<x-error-page codigo="503" titulo="Estamos haciendo mejoras" mensaje="El sitio está en mantenimiento por un rato. Volvé a probar en unos minutos.">
    <x-slot:acciones>
        <x-ui.button size="lg" onclick="location.reload()">Reintentar</x-ui.button>
    </x-slot:acciones>
</x-error-page>
