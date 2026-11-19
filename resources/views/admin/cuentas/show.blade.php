{{--
    Revisión de la cuenta de cobro: el CBU que escribió el alumno junto a la imagen que subió, para compararlos
    a ojo cuando hay un reclamo o falló un pago (no se revisan todas). Quien revisa la verifica, o la rechaza con un
    motivo (el alumno lo lee y la vuelve a cargar).
    Solo entra quien tiene el permiso `ver_cuentas`; cada vez que se abre queda anotado en el historial.

    Dónde tocar: cómo se muestra el CBU, en RevisionCuentasService::formatear; los permisos, en routes/web.php.
--}}
@use('App\Enums\AccountStatus')

@php
    $titular = $cuenta->person;
    $esImagen = str_starts_with((string) $cuenta->document?->mime, 'image/');
    $vinculo = $titular->id === $inscripcion->applicant_person_id
        ? 'El mismo alumno'
        : ($inscripcion->householdMembers->firstWhere('person_id', $titular->id)?->relationship->titulo() ?? '');
@endphp

<x-admin-layout :titulo="'Cuenta de cobro · '.$inscripcion->reference">
    <a href="{{ route('admin.inscripciones.ver', $inscripcion) }}#cuenta" class="mb-4 inline-block text-sm font-medium text-brand-strong hover:underline">← Volver a la inscripción</a>

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="titulo-cuenta">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 id="titulo-cuenta" class="text-lg font-semibold text-slate-800">Cuenta de cobro de {{ $inscripcion->applicant->full_name ?? 'un alumno sin nombre cargado' }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $inscripcion->reference }} · Cargada el {{ $cuenta->created_at->format('d/m/Y H:i') }}</p>
            </div>
            <x-ui.badge :tone="$cuenta->status->tone()">{{ $cuenta->status->label() }}</x-ui.badge>
        </div>

        <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="note">
            Estás viendo el CBU completo. Esta consulta queda registrada en el historial de la inscripción (quién y cuándo, sin el número).
        </p>

        @if ($errors->has('reason'))
            <p role="alert" class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('reason') }}</p>
        @endif
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="que-escribio">
            <h2 id="que-escribio" class="mb-4 text-base font-semibold text-slate-800">Lo que escribió el alumno</h2>

            <p class="text-xs font-medium text-slate-500">CBU</p>
            <p class="mt-1 select-all font-mono text-2xl tracking-wider text-slate-900" aria-label="CBU completo">{{ $cbu }}</p>

            <dl class="mt-6 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                <x-admin.dato etiqueta="Titular">{{ $titular->full_name }}</x-admin.dato>
                <x-admin.dato etiqueta="Vínculo con el alumno">{{ $vinculo }}</x-admin.dato>
                <x-admin.dato etiqueta="DNI del titular">{{ $titular->document_number }}</x-admin.dato>
                <x-admin.dato etiqueta="CUIL del titular">{{ $titular->cuil }}</x-admin.dato>
            </dl>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="imagen">
            <h2 id="imagen" class="mb-4 text-base font-semibold text-slate-800">La imagen que subió</h2>

            @if ($cuenta->document === null)
                <p class="text-sm text-slate-600">No hay imagen cargada.</p>
            @elseif ($esImagen)
                <a href="{{ route('documentos.mostrar', $cuenta->document) }}" target="_blank" rel="noopener">
                    <img src="{{ route('documentos.mostrar', $cuenta->document) }}" alt="Captura del CBU que subió el alumno"
                         class="max-h-[32rem] w-full rounded-xl border border-slate-200 object-contain">
                </a>
                <p class="mt-2 text-xs text-slate-500">Tocá la imagen para verla en grande.</p>
            @else
                <a href="{{ route('documentos.mostrar', $cuenta->document) }}" target="_blank" rel="noopener"
                   class="font-medium text-brand-strong hover:underline">Abrir el PDF que subió el alumno</a>
            @endif
        </section>
    </div>

    <section class="my-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="revision">
        <h2 id="revision" class="mb-1 text-base font-semibold text-slate-800">¿Coinciden?</h2>
        <p class="mb-4 text-sm text-slate-600">Compará número por número. Si no coinciden, rechazala con el motivo: el alumno lo lee en su panel y vuelve a cargarla.</p>

        {{-- Quién revisó y cuándo no se muestra acá: está en Auditoría → Historial de inscripciones. --}}
        @if ($cuenta->status !== AccountStatus::Pendiente && $cuenta->reviewed_at)
            <p class="mb-4 text-xs text-slate-500">
                {{ $cuenta->status->label() }}
                @if ($cuenta->status === AccountStatus::Rechazada && $cuenta->rejection_reason)
                    <br>Motivo: {{ $cuenta->rejection_reason }}
                @endif
            </p>
        @endif

        <div class="flex flex-wrap items-start gap-4">
            @if ($cuenta->status !== AccountStatus::Verificada)
                <form method="POST" action="{{ route('admin.cuentas.verificar', [$inscripcion, $cuenta]) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-brand-strong px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Coincide: verificar la cuenta</button>
                </form>
            @endif

            @if ($cuenta->status !== AccountStatus::Rechazada)
                <details class="text-sm">
                    <summary class="cursor-pointer rounded-lg border border-red-300 px-4 py-2 font-semibold text-red-700 hover:bg-red-50">No coincide: rechazar</summary>
                    <form method="POST" action="{{ route('admin.cuentas.rechazar', [$inscripcion, $cuenta]) }}" class="mt-3 space-y-2">
                        @csrf
                        <label for="motivo" class="block font-medium text-slate-600">Motivo (lo lee el alumno)</label>
                        <textarea id="motivo" name="reason" rows="3" required minlength="5" maxlength="500"
                                  class="w-full max-w-md rounded-lg border border-slate-300 p-2 text-sm">{{ old('reason') }}</textarea>
                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Rechazar la cuenta</button>
                    </form>
                </details>
            @endif
        </div>
    </section>
</x-admin-layout>
