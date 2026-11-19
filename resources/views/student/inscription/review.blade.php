{{--
    Último paso: "Revisar y enviar". Lista cada paso con lo que le falta (datos y documentos obligatorios)
    y, cuando está todo completo, deja enviar la inscripción. Las cuentas las hace App\Services\EnvioService.

    Dónde tocar:
     - Qué falta en cada paso: EnvioService (datos obligatorios) y document_requirements (documentos).
     - El texto de confirmación al enviar: data-confirmar del formulario de abajo.
--}}
<x-app-layout>
    <x-inscripcion.marco :marco="$marco" titulo="Revisar y enviar">
        <p class="mt-2 text-slate-600">
            Antes de enviar, controlá que esté todo completo. Una vez enviada, no vas a poder modificarla
            hasta que la revisemos.
        </p>

        @if (session('error'))
            <p role="alert" class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
        @endif

        <ul class="mt-8 space-y-3">
            @foreach ($pasosARevisar as $paso)
                @php($estado = $resumen[$paso->clave])

                <li class="rounded-xl border bg-white p-4 {{ $estado->estaCompleto() ? 'border-slate-200' : 'border-red-200' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium text-slate-800">{{ $paso->titulo }}</p>

                        @if ($estado->estaCompleto())
                            <span class="text-sm font-medium text-green-700">✓ Completo</span>
                        @else
                            <span class="text-sm font-medium text-red-700">Falta completar</span>
                        @endif
                    </div>

                    @unless ($estado->estaCompleto())
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-600">
                            @unless ($estado->datosCompletos)
                                <li>Faltan datos obligatorios.</li>
                            @endunless

                            @foreach ($estado->documentosFaltantes as $pedido)
                                <li>
                                    {{ $pedido->documento?->status === \App\Enums\DocumentStatus::Rechazado ? 'Reemplazar el documento rechazado:' : 'Falta subir:' }} {{ $pedido->tipo->name }}
                                    @if ($pedido->persona?->full_name)
                                        ({{ $pedido->persona->full_name }})
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($paso->url)
                            <a href="{{ $paso->url }}" class="mt-3 inline-block text-sm font-medium text-brand underline">Ir a este paso</a>
                        @endif
                    @endunless
                </li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('inscripcion.enviar') }}" class="mt-8"
              data-confirmar="¿Enviar la inscripción? Después no vas a poder modificarla hasta que la revisemos.">
            @csrf

            <x-ui.button type="submit" :disabled="! $estaCompleta">Enviar inscripción</x-ui.button>
        </form>

        @unless ($estaCompleta)
            <p class="mt-3 text-sm text-slate-500">El botón se habilita cuando esté todo completo.</p>
        @endunless
    </x-inscripcion.marco>

    @push('scripts')
        @vite('resources/js/pages/paso-revisar.js')
    @endpush
</x-app-layout>
