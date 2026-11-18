{{--
    "Mi cuenta de cobro": el alumno carga el CBU y la imagen del CBU una vez aprobada su beca.
    La cuenta es UNA sola y sirve para todas sus becas. Se guarda desde el navegador con
    resources/js/pages/cuenta.js (API: POST /api/payment-account, ver routes/api.php).

    Dónde tocar:
     - Quién puede ser titular y qué datos se piden de cada uno: CuentaDeCobroService::titulares.
     - Reglas de los campos: PaymentAccountRequest (y App\Rules\Cbu para el CBU).
     - Los datos del titular (DNI, CUIL, nombre, apellido, fecha de nacimiento) solo se muestran si faltan: lo decide el
       atributo data-faltan de cada opción del desplegable.
--}}
<x-app-layout>
    <x-ui.section class="max-w-3xl mx-auto px-5 sm:px-6 lg:px-8 py-10">
        <a href="{{ route('panel') }}" class="text-sm text-brand underline">&larr; Volver a Mi panel</a>

        <h1 class="mt-4 text-3xl font-bold text-slate-800">Mi cuenta de cobro</h1>
        <p class="mt-2 text-slate-600">
            Es <strong>una sola cuenta</strong> para todas tus becas aprobadas: ahí vas a cobrar Estudio, Transporte o las dos.
            Tiene que ser una cuenta del <strong>Banco Provincia</strong> (el CBU empieza con {{ $prefijoCbu }}), tuya o de tu madre
            o tu padre (o tutora o tutor).
        </p>

        @if ($cuentaActual)
            <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700" role="status">
                <p class="font-medium text-slate-800">Cuenta cargada el {{ $cuentaActual['cargada_el'] }}</p>
                <p class="mt-1">
                    CBU terminado en <strong>{{ $cuentaActual['ultimos_digitos'] }}</strong>
                    @if ($cuentaActual['titular'])
                        · Titular: {{ $cuentaActual['titular'] }}@if ($cuentaActual['vinculo']) ({{ $cuentaActual['vinculo'] }})@endif
                    @endif
                </p>
                @if ($cuentaActual['imagen_url'])
                    <p class="mt-1"><a href="{{ $cuentaActual['imagen_url'] }}" target="_blank" rel="noopener" class="text-brand underline">Ver la imagen del CBU</a></p>
                @endif
                @if ($cuentaActual['estado'] === \App\Enums\AccountStatus::Rechazada)
                    <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-red-700" role="alert">
                        La administración la rechazó@if ($cuentaActual['motivo_rechazo']): {{ $cuentaActual['motivo_rechazo'] }}@else.@endif
                        Cargá la cuenta de nuevo acá abajo.
                    </p>
                @else
                    @if ($cuentaActual['estado'] === \App\Enums\AccountStatus::Verificada)
                        <p class="mt-2">La administración ya revisó esta cuenta y está todo bien.</p>
                    @endif
                @endif
                <p class="mt-2 text-slate-500">Si el CBU está mal o querés cobrar en otra cuenta, cargá la nueva acá abajo: reemplaza a esta. Revisá bien el CBU antes de guardar: si está mal, el pago no te va a llegar.</p>
            </div>
        @endif

        <form id="cuenta-form" novalidate class="mt-8 space-y-8"
              data-api-url="{{ route('api.payment-account.store') }}"
              data-url-siguiente="{{ route('panel') }}">

            <p data-form-message role="status" class="rounded-xl px-4 py-3 text-sm" hidden></p>

            <fieldset class="grid gap-4" data-form-body>
                <legend class="text-lg font-semibold text-slate-800 mb-2">{{ $cuentaActual ? 'Cargar otra cuenta' : 'Cargar mi cuenta' }}</legend>

                <x-ui.field name="holder" label="¿De quién es la cuenta?" required>
                    <x-ui.select id="holder" name="holder">
                        <option value="" data-faltan="">Seleccioná una opción</option>
                        @foreach ($titulares as $titular)
                            <option value="{{ $titular->clave->value }}" data-faltan="{{ implode(',', $titular->faltan) }}">{{ $titular->etiqueta }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                {{-- Solo aparecen los datos que le faltan a la persona elegida (si ya está cargada, ninguno). --}}
                <div data-datos-titular class="grid gap-4 sm:grid-cols-2" hidden>
                    <p class="text-sm text-slate-600 sm:col-span-2">
                        Necesitamos estos datos del titular de la cuenta para poder pagarte.
                    </p>

                    <x-ui.field name="document_number" label="DNI del titular" required hint="Solo números, sin puntos." data-campo="document_number" hidden>
                        <x-ui.input id="document_number" name="document_number" inputmode="numeric" maxlength="10" disabled />
                    </x-ui.field>

                    <x-ui.field name="cuil" label="CUIL del titular" required hint="Con o sin guiones. Tiene que coincidir con el DNI." data-campo="cuil" hidden>
                        <x-ui.input id="cuil" name="cuil" inputmode="numeric" maxlength="13" placeholder="20-12345678-6" disabled />
                    </x-ui.field>

                    <x-ui.field name="first_name" label="Nombre del titular" required data-campo="first_name" hidden>
                        <x-ui.input id="first_name" name="first_name" maxlength="100" disabled />
                    </x-ui.field>

                    <x-ui.field name="last_name" label="Apellido del titular" required data-campo="last_name" hidden>
                        <x-ui.input id="last_name" name="last_name" maxlength="100" disabled />
                    </x-ui.field>

                    <x-ui.field name="birth_date" label="Fecha de nacimiento del titular" required hint="La usamos para comprobar que es la persona correcta." data-campo="birth_date" hidden>
                        <x-ui.input id="birth_date" name="birth_date" type="date" disabled />
                    </x-ui.field>
                </div>

                <x-ui.field name="cbu" label="CBU" required hint="22 números, de una cuenta del Banco Provincia ({{ $prefijoCbu }}...). Podés copiarlo desde tu home banking o Cuenta DNI.">
                    <x-ui.input id="cbu" name="cbu" inputmode="numeric" maxlength="30" autocomplete="off" />
                </x-ui.field>

                <x-ui.field name="imagen" label="Imagen del CBU" required
                            hint="Una captura de pantalla del home banking o de Cuenta DNI donde se vea el CBU. La usamos para chequear el número si falla un pago. JPG, PNG o PDF.">
                    <input id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,application/pdf"
                           class="block w-full text-sm text-slate-600 file:mr-4 file:cursor-pointer file:rounded-lg file:border file:border-brand file:bg-white file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand hover:file:bg-slate-50">
                </x-ui.field>
            </fieldset>

            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit" data-action="guardar-cuenta">Guardar mi cuenta</x-ui.button>
                <x-ui.button variant="outline" :href="route('panel')">Cancelar</x-ui.button>
            </div>
        </form>
    </x-ui.section>

    @push('scripts')
        @vite('resources/js/pages/cuenta.js')
    @endpush
</x-app-layout>
