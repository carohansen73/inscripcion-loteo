{{-- 429: demasiados intentos (límites de registro, contacto, clave olvidada). La espera viene en la cabecera Retry-After. --}}
@php
    $espera = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $cuanto = $espera >= 120 ? ceil($espera / 60).' minutos' : ($espera >= 60 ? '1 minuto' : $espera.' segundos');
@endphp

<x-error-page codigo="429" titulo="Hiciste demasiados intentos" mensaje="Por seguridad, frenamos los pedidos repetidos. Esperá un rato y volvé a probar.">
    @if ($espera > 0)
        <x-slot:extra>Podés volver a intentarlo en {{ $cuanto }}.</x-slot:extra>
    @endif
</x-error-page>
