{{-- Sección de contacto sobre fondo oscuro. Con `mapa`, en lugar del formulario muestra dónde queda la oficina
     (para las pantallas de la inscripción: enviar el formulario recarga la página y se pierde lo no guardado). --}}
@props(['mapa' => false])

@php
    $direccion = config('loteo.datos_de_contacto.direccion');
    // wa.me pide el número con código de país (54) y el 9 de los celulares, solo dígitos.
    $whatsapp = 'https://wa.me/549'.preg_replace('/\D/', '', (string) config('loteo.datos_de_contacto.whatsapp'));
@endphp
<x-ui.section tone="dark" id="contacto">
    <div class="max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-5 gap-12 pb-16">

        <div class="md:col-span-2">
            <h2 class="font-display text-3xl font-bold text-white mb-3">¿Necesitás ayuda?</h2>
            <p class="text-sm text-blue-200 leading-relaxed mb-10 max-w-xs">
                Nuestro equipo está listo para ayudarte.
                Escribinos por cualquiera de nuestros canales.
            </p>

            @if (config('loteo.datos_de_contacto.telefono'))
            <x-ui.icon-item label="Llamanos" :value="config('loteo.datos_de_contacto.telefono')" class="mb-6">
                <svg class="w-5 h-5 text-accent" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                </svg>
            </x-ui.icon-item>
            @endif

            <x-ui.icon-item label="Email" :value="config('loteo.mails.contacto')" class="mb-6">
                <svg class="w-5 h-5 text-accent" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                </svg>
            </x-ui.icon-item>

            @if (config('loteo.datos_de_contacto.whatsapp'))
            <x-ui.icon-item label="WhatsApp" :value="config('loteo.datos_de_contacto.whatsapp')" :href="$whatsapp" class="mb-6">
                <svg class="w-5 h-5 text-accent" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
                </svg>
            </x-ui.icon-item>
            @endif

            @if (config('loteo.datos_de_contacto.horario'))
            <x-ui.icon-item label="Horario de atención" :value="config('loteo.datos_de_contacto.horario')">
                <svg class="w-5 h-5 text-accent" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" />
                </svg>
            </x-ui.icon-item>
            @endif
        </div>

        @if ($mapa)
            <div class="md:col-span-3">
                <iframe title="Mapa de la oficina: {{ $direccion }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        src="https://maps.google.com/maps?q={{ urlencode($direccion) }}&z=16&hl=es&output=embed"
                        class="h-80 w-full rounded-2xl border border-blue-900 bg-blue-900"></iframe>
                <p class="mt-3 text-sm text-blue-200">Oficina de Desarrollo Territorial, {{ $direccion }}.</p>
            </div>
        @else
            <form method="POST" action="{{ route('contacto.enviar') }}"
                  class="md:col-span-3 bg-blue-950 border border-blue-900 rounded-2xl p-7 flex flex-col gap-3.5">
                @csrf

                @if (session('contacto_ok'))
                    <p role="status" class="text-sm rounded-xl bg-emerald-950 border border-emerald-800 text-emerald-300 px-4 py-3">
                        ¡Listo! Recibimos tu consulta y te respondemos por email.
                    </p>
                @endif

                @if ($errors->any())
                    <ul role="alert" class="text-sm rounded-xl bg-red-950 border border-red-800 text-red-300 px-4 py-3 list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                <x-ui.input dark name="nombre" :value="old('nombre')" placeholder="Nombre y apellido" aria-label="Nombre y apellido" autocomplete="name" required />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <x-ui.input dark type="email" name="email" :value="old('email')" placeholder="Tu email" aria-label="Email" autocomplete="email" required />
                    <x-ui.input dark type="tel" name="telefono" :value="old('telefono')" placeholder="Tu teléfono (WhatsApp)" aria-label="Teléfono (WhatsApp)" autocomplete="tel" inputmode="tel" required />
                </div>
                <x-ui.textarea dark name="mensaje" placeholder="¿En qué podemos ayudarte?" aria-label="Mensaje" required>{{ old('mensaje') }}</x-ui.textarea>

                <x-ui.button variant="gradient" type="submit" class="w-full" shine>
                    Enviar mensaje
                </x-ui.button>
                <p class="text-xs text-blue-200">Usamos tus datos solo para responderte. Más en la <a href="{{ route('legales.privacidad') }}" class="underline hover:text-white">política de privacidad</a>.</p>
            </form>
        @endif
    </div>
</x-ui.section>
