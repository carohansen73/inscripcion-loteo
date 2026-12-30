@props(['ingreso' => null])

<p {{ $attributes->merge(['class' => 'text-sm text-gray-700']) }}>
    @if ($ingreso)
        {{ $ingreso->tipo->etiqueta() }} · <strong class="text-gray-900">$ {{ number_format((float) $ingreso->monto_mensual, 2, ',', '.') }}</strong> por mes
        @if ($ingreso->antiguedad_meses !== null) · {{ $ingreso->antiguedad_meses }} meses de antigüedad @endif
    @else
        Sin ingresos cargados.
    @endif
</p>
