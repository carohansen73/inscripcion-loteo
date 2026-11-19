{{--
    Las fotos del DNI (frente y dorso) de una persona, junto a sus datos, para compararlas de una vez con el nombre, el
    número y la fecha de nacimiento. Cada foto se puede agrandar al tocarla y se aprueba o rechaza ahí mismo.
    Uso:  <x-admin.dni :pedidos="$dniPorPersona->get($persona->id, collect())" :inscripcion="$inscripcion" :tipo="$tipo" />
    Si la persona no tiene pedidos de DNI, no muestra nada. Necesita `ampliada` (Alpine) de la raíz de la ficha.
    Dónde tocar: el tamaño de la foto (max-h-56) y el orden (frente, dorso: viene de `document_requirements`).
--}}
@props(['pedidos', 'inscripcion', 'tipo'])

@if ($pedidos->isNotEmpty())
    <div class="mt-4 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
        @foreach ($pedidos as $pedido)
            @php($documento = $pedido->documento)
            <figure class="rounded-xl border border-slate-200 p-3">
                <figcaption class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $pedido->tipo->name }}</figcaption>

                @if ($documento === null)
                    <x-ui.badge :tone="$pedido->obligatorio ? 'accent' : 'neutral'">{{ $pedido->obligatorio ? 'Falta (obligatorio)' : 'No subido (opcional)' }}</x-ui.badge>
                @else
                    @php($url = route('documentos.mostrar', $documento))
                    @if (str_starts_with((string) $documento->mime, 'image/'))
                        <button type="button" @click="ampliada = @js($url)" class="block w-full cursor-zoom-in rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400">
                            <img src="{{ $url }}" alt="{{ $pedido->tipo->name }} (tocá para agrandar)" loading="lazy"
                                 class="mx-auto max-h-56 w-auto max-w-full rounded-lg border border-slate-200 object-contain">
                        </button>
                    @else
                        {{-- El DNI casi siempre es una imagen, pero también se acepta un PDF: ahí se ve dentro de un recuadro. --}}
                        <iframe src="{{ $url }}" title="{{ $pedido->tipo->name }}" loading="lazy"
                                class="h-56 w-full rounded-lg border border-slate-200 bg-slate-50"></iframe>
                    @endif

                    <a href="{{ $url }}" target="_blank" rel="noopener"
                       class="mt-2 inline-block text-xs font-medium text-brand-strong hover:underline">Abrir en otra pestaña<span class="sr-only"> {{ $pedido->tipo->name }}</span></a>

                    <div class="mt-2">
                        @include('admin.inscripciones._revision', ['pedido' => $pedido, 'inscripcion' => $inscripcion, 'tipo' => $tipo])
                    </div>
                @endif
            </figure>
        @endforeach
    </div>
@endif
