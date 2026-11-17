{{--
    Carga de la cuenta de cobro por un administrador, en nombre del alumno (para quien no puede hacerlo solo).
    Es el mismo formulario que ve el alumno: titular, CBU, imagen del CBU y, si el titular no está cargado o le
    faltan datos, DNI, CUIL, nombre, apellido y fecha de nacimiento. La cuenta queda "sin verificar" y en el historial figura quién la cargó.
    Solo entra quien tiene el permiso `cargar_cuentas`.

    Dónde tocar: reglas de los campos en App\Http\Requests\Inscription\PaymentAccountRequest (la usa también el alumno);
    quién puede ser titular, en CuentaDeCobroService::titulares. Los datos del titular aparecen solo si le faltan
    (atributo data-faltan de cada opción, que lee Alpine).
--}}
@php
    $alumno = $inscripcion->applicant;
    $campo = 'mt-1 w-full rounded-lg border border-slate-300 p-2 text-sm';
    $datosDelTitular = [
        'document_number' => ['DNI del titular', 'Solo números, sin puntos.', 'numeric', 10],
        'cuil' => ['CUIL del titular', 'Con o sin guiones. Tiene que coincidir con el DNI.', 'numeric', 13],
        'first_name' => ['Nombre del titular', null, 'text', 100],
        'last_name' => ['Apellido del titular', null, 'text', 100],
        'birth_date' => ['Fecha de nacimiento del titular', null, 'date', 10],
    ];
@endphp

<x-admin-layout :titulo="'Cargar cuenta · '.$inscripcion->reference">
    <a href="{{ route('admin.inscripciones.ver', $inscripcion) }}#cuenta" class="mb-4 inline-block text-sm font-medium text-brand-strong hover:underline">← Volver a la inscripción</a>

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="titulo-carga">
        <h2 id="titulo-carga" class="text-lg font-semibold text-slate-800">Cargar la cuenta de cobro de {{ $alumno->full_name ?? 'un alumno sin nombre cargado' }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ $inscripcion->reference }} · DNI {{ $alumno->document_number }}</p>

        <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="note">
            Estás cargando la cuenta <strong>en nombre del alumno</strong>. Queda registrado a tu nombre en el historial de la inscripción.
            Es <strong>una sola cuenta</strong> para todas sus becas aprobadas, de una cuenta del Banco Provincia (el CBU empieza con {{ $prefijoCbu }}).
        </p>

        @if ($cuentaActual)
            <p class="mt-4 text-sm text-slate-700">
                Ya tiene una cuenta cargada (CBU terminado en <strong>{{ $cuentaActual['ultimos_digitos'] }}</strong>, {{ $cuentaActual['estado']->label() }}).
                La que cargues ahora la reemplaza y la anterior queda guardada con su imagen.
            </p>
        @endif
    </section>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Revisá los datos: {{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('admin.cuentas.guardar', $inscripcion) }}" enctype="multipart/form-data"
          class="space-y-6 rounded-2xl bg-white p-6 shadow-sm"
          x-data="{ faltan: [] }"
          x-init="faltan = ($refs.titular.selectedOptions[0]?.dataset.faltan ?? '').split(',').filter(Boolean)">
        @csrf

        <div>
            <label for="holder" class="block text-sm font-medium text-slate-700">¿De quién es la cuenta?</label>
            <select id="holder" name="holder" x-ref="titular" required class="{{ $campo }} sm:max-w-md"
                    x-on:change="faltan = ($event.target.selectedOptions[0]?.dataset.faltan ?? '').split(',').filter(Boolean)">
                <option value="" data-faltan="">Seleccioná una opción</option>
                @foreach ($titulares as $titular)
                    <option value="{{ $titular->clave->value }}" data-faltan="{{ implode(',', $titular->faltan) }}" @selected(old('holder') === $titular->clave->value)>{{ $titular->etiqueta }}</option>
                @endforeach
            </select>
            @error('holder')
                <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        {{-- Solo aparecen los datos que le faltan a la persona elegida (si ya está cargada, ninguno). --}}
        <div x-show="faltan.length > 0" x-cloak class="grid gap-4 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
            <p class="text-sm text-slate-600 sm:col-span-2">Faltan datos del titular, necesarios para poder pagar.</p>

            @foreach ($datosDelTitular as $nombre => [$etiqueta, $ayuda, $tipo, $largo])
                <div x-show="faltan.includes('{{ $nombre }}')" x-cloak>
                    <label for="{{ $nombre }}" class="block text-sm font-medium text-slate-700">{{ $etiqueta }}</label>
                    <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo === 'date' ? 'date' : 'text' }}" value="{{ old($nombre) }}" @if ($tipo !== 'date') maxlength="{{ $largo }}" @endif
                           @if ($tipo === 'numeric') inputmode="numeric" @endif
                           x-bind:disabled="! faltan.includes('{{ $nombre }}')"
                           class="{{ $campo }}">
                    @if ($ayuda)
                        <p class="mt-1 text-xs text-slate-500">{{ $ayuda }}</p>
                    @endif
                    @error($nombre)
                        <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        <div>
            <label for="cbu" class="block text-sm font-medium text-slate-700">CBU</label>
            <input id="cbu" name="cbu" type="text" inputmode="numeric" maxlength="30" autocomplete="off" required
                   value="{{ old('cbu') }}" class="{{ $campo }} font-mono sm:max-w-md">
            <p class="mt-1 text-xs text-slate-500">22 números ({{ $prefijoCbu }}...). Se aceptan espacios o guiones. Copialo igual que figura en la captura.</p>
            @error('cbu')
                <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="imagen" class="block text-sm font-medium text-slate-700">Imagen del CBU</label>
            <input id="imagen" name="imagen" type="file" required accept="image/jpeg,image/png,application/pdf"
                   class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:cursor-pointer file:rounded-lg file:border file:border-slate-300 file:bg-white file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-50">
            <p class="mt-1 text-xs text-slate-500">Captura del home banking o de Cuenta DNI donde se vea el CBU. JPG, PNG o PDF. Sirve para chequear el número si falla un pago.</p>
            @error('imagen')
                <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-lg bg-brand-strong px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Guardar la cuenta</button>
            <a href="{{ route('admin.inscripciones.ver', $inscripcion) }}#cuenta" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</a>
        </div>
    </form>
</x-admin-layout>
