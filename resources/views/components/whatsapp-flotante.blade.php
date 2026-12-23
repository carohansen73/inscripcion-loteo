{{--
    Botón flotante de WhatsApp (abajo a la derecha). Al tocarlo abre una ventanita con los datos de la oficina
    y el botón "Abrir chat", que lleva a WhatsApp con un mensaje ya escrito.
    El número y el horario salen de config/loteo.php (LOTEO_WHATSAPP y LOTEO_HORARIO en el .env).
    Si no hay número cargado, no se muestra nada.
--}}
@php
    $contacto = config('loteo.datos_de_contacto');
    $numero = $contacto['whatsapp'] ?? null;
    // wa.me pide el número completo sin símbolos: 54 (Argentina) + 9 (celular) + característica y número.
    $link = $numero
        ? 'https://wa.me/549'.preg_replace('/\D/', '', $numero).'?text='.rawurlencode('Hola, quiero hacer una consulta sobre la inscripción a Mi Lote – Mi Casa.')
        : null;
@endphp

@if ($link)
    <div x-data="{ abierto: false }"
         @keydown.escape.window="abierto = false"
         @click.outside="abierto = false"
         class="fixed bottom-4 right-4 z-40 flex flex-col items-end gap-3 sm:bottom-6 sm:right-6 print:hidden">

        <div x-show="abierto" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             id="whatsapp-popup" role="dialog" aria-labelledby="whatsapp-popup-titulo"
             class="w-[min(20rem,calc(100vw-2rem))] overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-black/5">

            <div class="flex items-start gap-3 bg-[#075e54] px-4 py-3 text-white">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/15">
                    <x-icons.whatsapp class="size-6" />
                </span>
                <div class="min-w-0 flex-1">
                    <p id="whatsapp-popup-titulo" class="font-semibold leading-tight">Oficina de Desarrollo Territorial</p>
                    <p class="text-sm text-white/80">{{ $numero }}</p>
                </div>
                <button type="button" @click="abierto = false" class="-mr-1 rounded p-1 text-white/80 hover:text-white focus-visible:outline-2 focus-visible:outline-white" aria-label="Cerrar">
                    <svg class="size-5" aria-hidden="true" viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
                </button>
            </div>

            <div class="space-y-3 bg-[#efeae2] p-4">
                <p class="w-fit max-w-[90%] rounded-lg rounded-tl-none bg-white px-3 py-2 text-sm text-gray-800 shadow-sm">
                    ¡Hola! 👋 ¿Tenés dudas con la inscripción? Escribinos y te respondemos por WhatsApp.
                </p>
                @if (! empty($contacto['horario']))
                    <p class="text-center text-xs text-gray-600">Horario de atención: {{ $contacto['horario'] }}</p>
                @endif
            </div>

            <div class="p-3">
                <a href="{{ $link }}" target="_blank" rel="noopener noreferrer"
                   class="flex w-full items-center justify-center gap-2 rounded-full bg-[#25d366] px-4 py-2.5 font-semibold text-white hover:bg-[#1ebe5b] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#25d366]">
                    <x-icons.whatsapp class="size-5" />
                    Abrir chat
                </a>
            </div>
        </div>

        <button type="button" @click="abierto = ! abierto"
                :aria-expanded="abierto.toString()" aria-expanded="false" aria-controls="whatsapp-popup"
                aria-label="Consultas por WhatsApp"
                class="flex size-14 items-center justify-center rounded-full bg-[#25d366] text-white shadow-lg transition hover:scale-105 hover:bg-[#1ebe5b] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#25d366]">
            <x-icons.whatsapp class="size-8" x-show="! abierto" />
            <svg x-show="abierto" x-cloak class="size-7" aria-hidden="true" viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
        </button>
    </div>
@endif
