{{-- Avisos al pie del encabezado: lo guardado, lo que falló y los errores de validación. --}}
@if (session('status'))
    <div role="status" {{ $attributes->merge(['class' => 'rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800']) }}>{{ session('status') }}</div>
@endif

@if (session('error'))
    <div role="alert" {{ $attributes->merge(['class' => 'rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800']) }}>{{ session('error') }}</div>
@endif

@if ($errors->any())
    <div role="alert" {{ $attributes->merge(['class' => 'rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700']) }}>
        <p class="font-medium">No se guardó. Revisá lo siguiente:</p>
        <ul class="mt-1 list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
