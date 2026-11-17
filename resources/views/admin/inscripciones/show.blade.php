{{--
    Detalle de una inscripción en el panel de administración (solo lectura): becas pedidas, datos del alumno,
    estudios, familia con ingresos y su suma, documentos, historial año a año, hermanos y registro de cambios, y la decisión de cada beca.
    Dónde tocar: cada bloque es una <section>; qué datos trae cada uno, en App\Services\DetalleAdminService.
    La ficha de una persona está en components/admin/persona.blade.php.
--}}
@use('App\Enums\DocumentStatus')
@use('App\Enums\ScholarshipStatus')
@use('App\Enums\ScholarshipType')
@use('App\Enums\UserPermission')

@php
    $alumno = $inscripcion->applicant;
    $dinero = fn ($monto) => '$ '.number_format((float) $monto, 2, ',', '.');
    $rutaDelListado = $becas->first()?->scholarship->type() === ScholarshipType::Transporte
        ? 'admin.inscripciones.transporte'
        : 'admin.inscripciones.estudio';
@endphp

<x-admin-layout :titulo="'Inscripción '.$inscripcion->reference">
    <a href="{{ route($rutaDelListado) }}" class="mb-4 inline-block text-sm font-medium text-brand-strong hover:underline">← Volver al listado</a>

    {{-- Resumen --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="resumen">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 id="resumen" class="text-lg font-semibold text-slate-800">{{ $alumno->full_name ?? 'Sin nombre cargado' }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $inscripcion->reference }} · Convocatoria {{ $inscripcion->call->year }} ·
                    Enviada el {{ $inscripcion->submitted_at?->format('d/m/Y H:i') ?? '—' }}
                </p>
            </div>
            <ul class="flex flex-wrap gap-2" aria-label="Becas pedidas">
                @foreach ($becas as $beca)
                    <li class="flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm">
                        <span class="font-medium text-slate-700">{{ $beca->scholarship->name }}</span>
                        <x-ui.badge :tone="$beca->status->tone()">{{ $beca->status->label() }}</x-ui.badge>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Decisión de cada beca: un solo formulario, un clic. El sistema guarda solo quién decidió y cuándo. --}}
    @foreach ($becas as $beca)
        @php
            $sePuedeDecidir = in_array($beca->status, ScholarshipStatus::enviadas(), true);
            // Si la validación falló en el formulario de esta beca, se muestran sus errores y lo que escribió.
            $esteFormulario = (int) old('beca') === $beca->id;
        @endphp

        <section id="beca-{{ $beca->id }}" class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="decision-{{ $beca->id }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 id="decision-{{ $beca->id }}" class="text-base font-semibold text-slate-800">Decisión · {{ $beca->scholarship->name }}</h2>
                <x-ui.badge :tone="$beca->status->tone()">{{ $beca->status->label() }}</x-ui.badge>
            </div>

            @if ($beca->decided_at)
                <p class="mb-4 text-xs text-slate-500">
                    Última decisión: {{ $beca->decidedBy?->email ?? '—' }} · {{ $beca->decided_at->format('d/m/Y H:i') }}
                </p>
            @endif

            @can(UserPermission::DecidirBecas->value)
                @if ($sePuedeDecidir)
                    <form method="POST" action="{{ route('admin.becas.decidir', [$inscripcion, $beca]) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="beca" value="{{ $beca->id }}">

                        <div>
                            <label for="observacion-{{ $beca->id }}" class="block text-sm font-medium text-slate-700">Observación para el alumno</label>
                            <p class="mb-1 text-xs text-slate-500">La ve en su panel y le llega por mail. Obligatoria si pedís correcciones (qué tiene que corregir) o rechazás (el motivo).</p>
                            <textarea id="observacion-{{ $beca->id }}" name="observation" rows="3" maxlength="1000"
                                      class="w-full rounded-lg border border-slate-300 p-2 text-sm">{{ $esteFormulario ? old('observation') : $beca->decision_reason }}</textarea>
                            @if ($esteFormulario)
                                @error('observation')
                                    <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="nota-{{ $beca->id }}" class="block text-sm font-medium text-slate-700">Nota interna</label>
                            <p class="mb-1 text-xs text-slate-500">Solo la ve la administración (por ejemplo: "se divide con su hermano"). Opcional.</p>
                            <textarea id="nota-{{ $beca->id }}" name="internal_note" rows="2" maxlength="1000"
                                      class="w-full rounded-lg border border-slate-300 p-2 text-sm">{{ $esteFormulario ? old('internal_note') : $beca->admin_note }}</textarea>
                            @if ($esteFormulario)
                                @error('internal_note')
                                    <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                @enderror
                                @error('decision')
                                    <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="decision" value="{{ ScholarshipStatus::Aprobada->value }}"
                                    class="rounded-lg bg-brand-strong px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Aprobar</button>
                            <button type="submit" name="decision" value="{{ ScholarshipStatus::Incompleta->value }}"
                                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Pedir correcciones</button>
                            <button type="submit" name="decision" value="{{ ScholarshipStatus::Rechazada->value }}"
                                    class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Rechazar</button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-slate-600">Esta beca todavía no fue enviada: no se puede decidir.</p>
                @endif
            @else
                @if ($beca->decision_reason)
                    <p class="text-sm text-slate-700"><span class="font-medium">Observación para el alumno:</span> {{ $beca->decision_reason }}</p>
                @endif
                @if ($beca->admin_note)
                    <p class="mt-2 text-sm text-slate-700"><span class="font-medium">Nota interna:</span> {{ $beca->admin_note }}</p>
                @endif
            @endcan
        </section>
    @endforeach

    {{-- Alumno --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="alumno">
        <h2 id="alumno" class="mb-4 text-base font-semibold text-slate-800">Alumno</h2>
        <x-admin.persona :persona="$alumno" />
    </section>

    {{-- Estudios y datos extra: se muestran solo los que corresponden a lo que pidió --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="estudios">
        <h2 id="estudios" class="mb-4 text-base font-semibold text-slate-800">Estudios y datos adicionales</h2>
        <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
            <x-admin.dato etiqueta="Institución">{{ $inscripcion->institution?->name }}</x-admin.dato>
            <x-admin.dato etiqueta="Carrera o curso">{{ $inscripcion->career }}</x-admin.dato>
            @if ($inscripcion->career_year !== null)
                <x-admin.dato etiqueta="Año que cursa">{{ $inscripcion->career_year }}</x-admin.dato>
            @endif
            @if ($inscripcion->establishment_city !== null)
                <x-admin.dato etiqueta="Ciudad donde estudia">{{ $inscripcion->establishment_city }}</x-admin.dato>
            @endif
            @if ($inscripcion->housing !== null)
                <x-admin.dato etiqueta="Vivienda">{{ \App\Enums\Housing::tryFrom($inscripcion->housing)?->label() ?? $inscripcion->housing }}</x-admin.dato>
            @endif
            @if ($inscripcion->has_vehicle !== null)
                <x-admin.dato etiqueta="Vehículo">{{ $inscripcion->has_vehicle ? 'Sí' : 'No' }}</x-admin.dato>
            @endif
            @if ($inscripcion->ticket_price !== null)
                <x-admin.dato etiqueta="Valor del pasaje (por viaje)">{{ $dinero($inscripcion->ticket_price) }}</x-admin.dato>
            @endif
            @if ($inscripcion->occupation !== null)
                <x-admin.dato etiqueta="Ocupación del alumno">{{ $inscripcion->occupation }}</x-admin.dato>
            @endif
            @if ($inscripcion->declared_income !== null)
                <x-admin.dato etiqueta="Ingresos del alumno">{{ $dinero($inscripcion->declared_income) }}</x-admin.dato>
            @endif
        </dl>
        @if ($inscripcion->applicant_note)
            <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><span class="font-medium">Comentario del alumno:</span> {{ $inscripcion->applicant_note }}</p>
        @endif
    </section>

    {{-- Familia --}}
    @if ($familiares->isNotEmpty() || $hijos->isNotEmpty())
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="familia">
            <h2 id="familia" class="mb-4 text-base font-semibold text-slate-800">Familia</h2>

            <div class="space-y-6">
                @foreach ($familiares as $miembro)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <h3 class="mb-3 text-sm font-semibold text-slate-700">{{ $miembro->relationship->titulo() }}</h3>
                        @if ($miembro->is_absent)
                            <p class="text-sm text-slate-600">Figura como ausente: {{ $miembro->absence_reason?->label() ?? 'sin motivo cargado' }}.</p>
                        @elseif ($miembro->person !== null)
                            <x-admin.persona :persona="$miembro->person" />
                            <dl class="mt-3 grid gap-x-6 gap-y-3 border-t border-slate-100 pt-3 sm:grid-cols-2 lg:grid-cols-3">
                                <x-admin.dato etiqueta="Ocupación">{{ $miembro->occupation }}</x-admin.dato>
                                <x-admin.dato etiqueta="Ingresos declarados">{{ $miembro->declared_income !== null ? $dinero($miembro->declared_income) : '' }}</x-admin.dato>
                            </dl>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($familiares->isNotEmpty())
                <dl class="mt-6 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-3" aria-label="Suma de ingresos declarados">
                    <x-admin.dato etiqueta="Ingresos de la familia">{{ $dinero($ingresos['familia']) }}</x-admin.dato>
                    <x-admin.dato etiqueta="Ingresos del alumno">{{ $dinero($ingresos['alumno']) }}</x-admin.dato>
                    <x-admin.dato etiqueta="Total declarado">{{ $dinero($ingresos['total']) }}</x-admin.dato>
                </dl>
            @endif

            @if ($hijos->isNotEmpty())
                <h3 class="mb-3 mt-6 text-sm font-semibold text-slate-700">Hijos del alumno ({{ $hijos->count() }})</h3>
                <ul class="space-y-2 text-sm text-slate-700">
                    @foreach ($hijos as $hijo)
                        <li class="rounded-xl bg-slate-50 px-4 py-2">
                            {{ $hijo->person?->full_name ?? 'Sin nombre cargado' }} · DNI {{ $hijo->person?->document_number ?? '—' }}
                            @if ($hijo->person?->birth_date)
                                · {{ $hijo->person->birth_date->format('d/m/Y') }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    {{-- Documentos: lo que se pide, de quién, y el archivo si ya se subió (se abre en otra pestaña) --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="documentos">
        <h2 id="documentos" class="mb-1 text-base font-semibold text-slate-800">Documentos</h2>
        @php($sinRevisar = $documentos->filter(fn ($pedido) => $pedido->documento?->status === DocumentStatus::Pendiente)->count())
        <p class="mb-4 text-sm text-slate-600">
            {{ $sinRevisar === 0 ? 'No hay documentos sin revisar.' : ($sinRevisar === 1 ? '1 documento sin revisar.' : $sinRevisar.' documentos sin revisar.') }}
        </p>

        @if ($errors->has('reason'))
            <p role="alert" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('reason') }}</p>
        @endif

        @if ($documentos->isEmpty())
            <p class="text-sm text-slate-600">Esta inscripción no pide documentos.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Documentos de la inscripción</caption>
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">Documento</th>
                            <th scope="col" class="py-2 pr-4 font-medium">De quién</th>
                            <th scope="col" class="py-2 pr-4 font-medium">Estado</th>
                            <th scope="col" class="py-2 pr-4 font-medium">Archivo</th>
                            <th scope="col" class="py-2 font-medium">Revisión</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($documentos as $pedido)
                            <tr>
                                <td class="py-2 pr-4 text-slate-800">{{ $pedido->tipo->name }}</td>
                                <td class="py-2 pr-4 text-slate-600">
                                    {{ $pedido->sujeto->label() }}@if ($pedido->persona?->full_name) · {{ $pedido->persona->full_name }}@endif
                                </td>
                                <td class="whitespace-nowrap py-2 pr-4">
                                    @if ($pedido->documento !== null)
                                        <x-ui.badge tone="brand">Subido</x-ui.badge>
                                    @elseif ($pedido->obligatorio)
                                        <x-ui.badge tone="accent">Falta (obligatorio)</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="neutral">No subido (opcional)</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-2">
                                    @if ($pedido->documento !== null)
                                        <a href="{{ route('documentos.mostrar', $pedido->documento) }}" target="_blank" rel="noopener"
                                           class="font-medium text-brand-strong hover:underline">Ver<span class="sr-only"> {{ $pedido->tipo->name }}</span></a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-2 align-top">
                                    @if ($pedido->documento !== null)
                                        @php($documento = $pedido->documento)
                                        <x-ui.badge :tone="$documento->status->tone()">{{ $documento->status->label() }}</x-ui.badge>

                                        @if ($documento->status !== DocumentStatus::Pendiente && $documento->reviewed_at)
                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ $documento->reviewedBy?->email ?? '—' }} · {{ $documento->reviewed_at->format('d/m/Y H:i') }}
                                            </p>
                                        @endif

                                        @if ($documento->status === DocumentStatus::Rechazado && $documento->rejection_reason)
                                            <p class="mt-1 max-w-xs text-xs text-slate-700">Motivo: {{ $documento->rejection_reason }}</p>
                                        @endif

                                        @can(UserPermission::RevisarDocumentos->value)
                                            <div class="mt-2 space-y-2">
                                                @if ($documento->status !== DocumentStatus::Aprobado)
                                                    <form method="POST" action="{{ route('admin.documentos.aprobar', [$inscripcion, $documento]) }}">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg bg-brand-strong px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90">
                                                            Aprobar<span class="sr-only"> {{ $pedido->tipo->name }}</span>
                                                        </button>
                                                    </form>
                                                @endif

                                                @if ($documento->status !== DocumentStatus::Rechazado)
                                                    <details class="text-xs">
                                                        <summary class="cursor-pointer font-semibold text-red-700 hover:underline">Rechazar<span class="sr-only"> {{ $pedido->tipo->name }}</span></summary>
                                                        <form method="POST" action="{{ route('admin.documentos.rechazar', [$inscripcion, $documento]) }}" class="mt-2 space-y-2">
                                                            @csrf
                                                            <label for="motivo-{{ $documento->id }}" class="block font-medium text-slate-600">Motivo (lo lee el alumno)</label>
                                                            <textarea id="motivo-{{ $documento->id }}" name="reason" rows="3" required minlength="5" maxlength="500"
                                                                      class="w-56 rounded-lg border border-slate-300 p-2 text-sm"></textarea>
                                                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Rechazar documento</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            </div>
                                        @endcan
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Cuenta de cobro: sin el permiso `ver_cuentas` se ve solo cómo va (titular y últimos 4 dígitos); con el permiso, además, se revisa --}}
    @if ($cuenta !== null || $becas->contains(fn ($beca) => $beca->status === ScholarshipStatus::Aprobada))
        <section id="cuenta" class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="cuenta-cobro">
            <h2 id="cuenta-cobro" class="mb-3 text-base font-semibold text-slate-800">Cuenta de cobro</h2>

            @if ($errors->has('cuenta'))
                <p role="alert" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('cuenta') }}</p>
            @endif

            @if ($cuenta === null)
                <p class="text-sm text-slate-600">El alumno todavía no cargó su cuenta de cobro.</p>
                @can('cargarCuentaDelAlumno', $inscripcion)
                    <a href="{{ route('admin.cuentas.cargar', $inscripcion) }}"
                       class="mt-4 inline-block rounded-lg bg-brand-strong px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Cargar la cuenta por el alumno</a>
                @endcan
            @else
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <x-ui.badge :tone="$cuenta['estado']->tone()">{{ $cuenta['estado']->label() }}</x-ui.badge>
                    @if ($cuenta['revisada_el'])
                        <span class="text-xs text-slate-500">{{ $cuenta['revisada_por'] ?? '—' }} · {{ $cuenta['revisada_el'] }}</span>
                    @endif
                </div>

                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-4">
                    <x-admin.dato etiqueta="Titular">{{ $cuenta['titular'] }}</x-admin.dato>
                    <x-admin.dato etiqueta="Vínculo con el alumno">{{ $cuenta['vinculo'] }}</x-admin.dato>
                    <x-admin.dato etiqueta="CBU">terminado en {{ $cuenta['ultimos_digitos'] }}</x-admin.dato>
                    <x-admin.dato etiqueta="Cargada el">{{ $cuenta['cargada_el'] }}</x-admin.dato>
                </dl>

                @if ($cuenta['motivo_rechazo'])
                    <p class="mt-3 text-sm text-slate-700"><span class="font-medium">Motivo del rechazo:</span> {{ $cuenta['motivo_rechazo'] }}</p>
                @endif

                @can('cargarCuentaDelAlumno', $inscripcion)
                    <a href="{{ route('admin.cuentas.cargar', $inscripcion) }}"
                       class="mt-4 mr-2 inline-block rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cambiar la cuenta del alumno</a>
                @endcan

                @can(UserPermission::VerCuentas->value)
                    <a href="{{ route('admin.cuentas.ver', $inscripcion) }}"
                       class="mt-4 inline-block rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Revisar la cuenta (ver el CBU y la imagen)</a>
                    <p class="mt-1 text-xs text-slate-500">Para cuando hay un reclamo o falló un pago. Mirar el CBU completo queda registrado en el historial.</p>
                @else
                    <p class="mt-3 text-xs text-slate-500">Para ver el CBU completo y la imagen hace falta un permiso especial.</p>
                @endcan
            @endif
        </section>
    @endif

    {{-- Hermanos: otras inscripciones de esta convocatoria con la misma madre o padre --}}
    @if ($hermanos->isNotEmpty())
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="hermanos">
            <h2 id="hermanos" class="mb-4 text-base font-semibold text-slate-800">Hermanos</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($hermanos as $hermano)
                    @php($otra = $hermano['inscripcion'])
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                        <div>
                            <a href="{{ route('admin.inscripciones.ver', $otra) }}" class="font-medium text-brand-strong hover:underline">{{ $otra->applicant->full_name ?? $otra->reference }}</a>
                            <span class="text-slate-600">· DNI {{ $otra->applicant->document_number }} · comparten: {{ implode(', ', $hermano['comparten']) }}</span>
                        </div>
                        <span class="flex flex-wrap gap-2">
                            @foreach ($otra->scholarships as $beca)
                                <x-ui.badge :tone="$beca->status->tone()">{{ $beca->scholarship->name }}: {{ $beca->status->label() }}</x-ui.badge>
                            @endforeach
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Historial año a año --}}
    @if ($otrosAnios->isNotEmpty())
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="otros-anios">
            <h2 id="otros-anios" class="mb-4 text-base font-semibold text-slate-800">Otras convocatorias del alumno</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($otrosAnios as $otra)
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                        <a href="{{ route('admin.inscripciones.ver', $otra) }}" class="font-medium text-brand-strong hover:underline">{{ $otra->call->year }} · {{ $otra->reference }}</a>
                        <span class="flex flex-wrap gap-2">
                            @foreach ($otra->scholarships as $beca)
                                <x-ui.badge :tone="$beca->status->tone()">{{ $beca->scholarship->name }}: {{ $beca->status->label() }}</x-ui.badge>
                            @endforeach
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Registro de cambios (lo ve solo la administración: incluye quién actuó) --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="historial">
        <h2 id="historial" class="mb-4 text-base font-semibold text-slate-800">Historial de cambios</h2>
        @if ($eventos->isEmpty())
            <p class="text-sm text-slate-600">Todavía no hay movimientos registrados.</p>
        @else
            <ol class="space-y-2 text-sm">
                @foreach ($eventos as $evento)
                    <li class="rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-slate-800">
                            <span class="font-medium">{{ $evento->type->label() }}</span>
                            @if ($evento->from_value !== null || $evento->to_value !== null)
                                · {{ $evento->from_value ?? '—' }} → {{ $evento->to_value ?? '—' }}
                            @endif
                        </p>
                        @if ($evento->message)
                            <p class="mt-1 text-slate-600">{{ $evento->message }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $evento->created_at->format('d/m/Y H:i') }} · {{ $evento->actor?->email ?? 'Sistema' }}
                        </p>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</x-admin-layout>
