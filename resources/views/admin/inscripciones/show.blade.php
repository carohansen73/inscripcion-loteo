{{--
    Detalle de una inscripción en el panel de administración (solo lectura): becas pedidas, datos del alumno,
    estudios, familia con ingresos y su suma, documentos, historial de becas (años anteriores), familiares inscriptos, y la decisión de cada beca.
    La decisión de cada beca va al final, a propósito (se decide después de revisar todo).
    Dónde tocar: cada bloque es una <section> con su número (x-admin.titulo-de-seccion) y el resumen lleva el avatar (x-admin.avatar); qué datos trae cada uno, en App\Services\DetalleAdminService.
    La ficha de una persona está en components/admin/persona.blade.php.
--}}
@use('App\Enums\DocumentStatus')
@use('App\Enums\ScholarshipStatus')
@use('App\Enums\ScholarshipType')
@use('App\Enums\UserPermission')

@php
    $alumno = $inscripcion->applicant;
    $n = 0; // número de cada tarjeta (se suma con @php($n++) antes de cada título: ver x-admin.titulo-de-seccion)
    $dinero = fn ($monto) => '$ '.number_format((float) $monto, 2, ',', '.');
    // La ficha es de UNA beca ($tipo): Estudio o Transporte se ven como dos inscripciones separadas.
    $rutaDelListado = $tipo === ScholarshipType::Transporte
        ? 'admin.inscripciones.transporte'
        : 'admin.inscripciones.estudio';
@endphp

<x-admin-layout :titulo="'Inscripción '.$inscripcion->reference">
    {{-- Raíz de la ficha: `ampliada` es la foto del DNI que se está viendo agrandada. --}}
    <div x-data="{ ampliada: null }" @keydown.escape.window="ampliada = null">
    <a href="{{ route($rutaDelListado) }}" class="mb-4 inline-block text-sm font-medium text-brand-strong hover:underline">← Volver al listado</a>

    {{-- Si el alumno pidió las dos becas: dos pestañas, una por beca (cada una se revisa y se decide por separado). --}}
    @if (count($tiposPedidos) > 1)
        <nav class="mb-6 flex gap-2 border-b border-slate-200" aria-label="Beca de esta inscripción">
            @foreach ($tiposPedidos as $otroTipo)
                <a href="{{ \App\Services\DetalleAdminService::url($inscripcion, $otroTipo) }}"
                   @if ($otroTipo === $tipo) aria-current="page" @endif
                   class="-mb-px border-b-2 px-3 py-2 text-sm font-medium {{ $otroTipo === $tipo ? 'border-indigo-600 text-brand-strong' : 'border-transparent text-slate-600 hover:text-slate-800' }}">
                    {{ $otroTipo->label() }}
                </a>
            @endforeach
        </nav>
    @endif

    {{-- Avisos de lo que hay por hacer en esta inscripción (solo mientras la beca espera una decisión). --}}
    @php($esperaDecision = $becas->contains(fn ($beca) => $beca->status === ScholarshipStatus::EnRevision))
    @if ($esperaDecision && $rechazados->isNotEmpty())
        <div role="status" class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">{{ $rechazados->count() === 1 ? 'Hay 1 documento rechazado.' : 'Hay '.$rechazados->count().' documentos rechazados.' }}</p>
            <p class="mt-1">El alumno no puede corregirlos hasta que le pidas correcciones. Hacelo abajo, en la decisión de la beca: le llega un solo mail con la lista y los motivos.</p>
        </div>
    @endif
    @if ($esperaDecision && $becas->contains(fn ($beca) => $beca->corrected_at))
        <div role="status" class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
            <p class="font-semibold">El alumno corrigió esta inscripción el {{ $becas->first(fn ($beca) => $beca->corrected_at)->corrected_at->format('d/m/Y H:i') }}.</p>
            <p class="mt-1">Revisá los documentos que quedaron sin revisar y volvé a decidir.</p>
        </div>
    @endif

    {{-- Resumen --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="resumen">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-center gap-4">
                <x-admin.avatar :persona="$alumno" class="h-16 w-16 text-xl" />
                <div>
                    <h2 id="resumen" class="text-lg font-semibold text-slate-800">{{ $alumno->full_name ?? 'Sin nombre cargado' }} <span class="text-sm font-normal text-slate-500">· {{ $tipo->label() }}</span></h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $inscripcion->reference }} · Convocatoria {{ $inscripcion->call->year }} ·
                        Enviada el {{ $inscripcion->submitted_at?->format('d/m/Y H:i') ?? '—' }}
                    </p>
                </div>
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

    {{-- Alumno --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="alumno">
        @php($n++)<x-admin.titulo-de-seccion id="alumno" :numero="$n">Alumno</x-admin.titulo-de-seccion>
        <x-admin.persona :persona="$alumno" />
        {{-- Las fotos del DNI van junto a los datos, para compararlas de una vez. --}}
        <x-admin.dni :pedidos="$dniPorPersona->get($alumno->id, collect())" :inscripcion="$inscripcion" :tipo="$tipo" />
    </section>

    {{-- Estudios y datos extra: solo lo que pide esta beca (Transporte: institución, carrera y valor del pasaje) --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="estudios">
        @php($n++)<x-admin.titulo-de-seccion id="estudios" :numero="$n">Estudios y datos adicionales</x-admin.titulo-de-seccion>
        <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
            <x-admin.dato etiqueta="Institución">{{ $inscripcion->institution?->name }}</x-admin.dato>
            <x-admin.dato etiqueta="Carrera o curso">{{ $inscripcion->career }}</x-admin.dato>
            @if ($tipo->pideAnioYCiudad() && $inscripcion->career_year !== null)
                <x-admin.dato etiqueta="Año que cursa">{{ $inscripcion->career_year }}</x-admin.dato>
            @endif
            @if ($tipo->pideAnioYCiudad() && $inscripcion->establishment_city !== null)
                <x-admin.dato etiqueta="Ciudad donde estudia">{{ $inscripcion->establishment_city }}</x-admin.dato>
            @endif
            @if ($tipo->pideDatosExtra() && $inscripcion->housing !== null)
                <x-admin.dato etiqueta="Vivienda">{{ \App\Enums\Housing::tryFrom($inscripcion->housing)?->label() ?? $inscripcion->housing }}</x-admin.dato>
            @endif
            @if ($tipo->pideDatosExtra() && $inscripcion->has_vehicle !== null)
                <x-admin.dato etiqueta="Vehículo">{{ $inscripcion->has_vehicle ? 'Sí' : 'No' }}</x-admin.dato>
            @endif
            @if ($tipo->pideValorDelPasaje() && $inscripcion->ticket_price !== null)
                <x-admin.dato etiqueta="Valor del pasaje (por viaje)">{{ $dinero($inscripcion->ticket_price) }}</x-admin.dato>
            @endif
            @if ($tipo->pideDatosExtra() && $inscripcion->occupation !== null)
                <x-admin.dato etiqueta="Ocupación del alumno">{{ $inscripcion->occupation }}</x-admin.dato>
            @endif
            @if ($tipo->pideDatosExtra() && $inscripcion->declared_income !== null)
                <x-admin.dato etiqueta="Ingresos del alumno">{{ $dinero($inscripcion->declared_income) }}</x-admin.dato>
            @endif
        </dl>
        @if ($inscripcion->applicant_note)
            <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><span class="font-medium">Comentario del alumno:</span> {{ $inscripcion->applicant_note }}</p>
        @endif
    </section>

    {{-- Familia: madre y padre (con la suma de ingresos). Los hijos van en su propia tarjeta, más abajo. --}}
    @if ($familiares->isNotEmpty())
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="familia">
            @php($n++)<x-admin.titulo-de-seccion id="familia" :numero="$n">Familia</x-admin.titulo-de-seccion>

            {{-- Cada familiar es un desplegable (como los grupos de documentos): cerrado se ve quién es y si hay algo por
                 revisar; al tocarlo se abren sus datos y las fotos del DNI. Para que arranque abierto, agregar `open`. --}}
            <div class="space-y-3">
                @foreach ($familiares as $miembro)
                    @php($pedidosDni = $miembro->person !== null ? $dniPorPersona->get($miembro->person->id, collect()) : collect())
                    @php($dniSinRevisar = $pedidosDni->filter(fn ($pedido) => $pedido->documento?->status === DocumentStatus::Pendiente)->count())
                    @php($dniRechazado = $pedidosDni->filter(fn ($pedido) => $pedido->documento?->status === DocumentStatus::Rechazado)->count())
                    @php($dniQueFalta = $pedidosDni->filter(fn ($pedido) => $pedido->documento === null && $pedido->obligatorio)->count())
                    <details class="group rounded-xl border border-slate-200">
                        <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                            <span>
                                <span class="font-medium text-slate-800">{{ $miembro->relationship->titulo() }}</span>
                                <span class="ml-2 text-sm text-slate-600">
                                    @if ($miembro->is_absent)
                                        Ausente
                                    @elseif ($miembro->person !== null)
                                        {{ $miembro->person->full_name }} · DNI {{ $miembro->person->document_number }}
                                    @endif
                                </span>
                            </span>
                            <span class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($dniSinRevisar > 0)
                                    <x-ui.badge tone="brand">DNI: {{ $dniSinRevisar }} sin revisar</x-ui.badge>
                                @endif
                                @if ($dniRechazado > 0)
                                    <x-ui.badge tone="accent">DNI: {{ $dniRechazado }} rechazado{{ $dniRechazado === 1 ? '' : 's' }}</x-ui.badge>
                                @endif
                                @if ($dniQueFalta > 0)
                                    <x-ui.badge tone="accent">DNI: faltan {{ $dniQueFalta }}</x-ui.badge>
                                @endif
                            </span>
                        </summary>

                        <div class="p-4">
                            @if ($miembro->is_absent)
                                <p class="text-sm text-slate-600">Figura como ausente: {{ $miembro->absence_reason?->label() ?? 'sin motivo cargado' }}.</p>
                            @elseif ($miembro->person !== null)
                                <x-admin.persona :persona="$miembro->person" />
                                @if ($tipo->asksParentIncome())
                                    <dl class="mt-3 grid gap-x-6 gap-y-3 border-t border-slate-100 pt-3 sm:grid-cols-2 lg:grid-cols-3">
                                        <x-admin.dato etiqueta="Ocupación">{{ $miembro->occupation }}</x-admin.dato>
                                        <x-admin.dato etiqueta="Ingresos declarados">{{ $miembro->declared_income !== null ? $dinero($miembro->declared_income) : '' }}</x-admin.dato>
                                    </dl>
                                @endif
                                {{-- Las fotos del DNI van al final, después de todos los datos. --}}
                                <x-admin.dni :pedidos="$pedidosDni" :inscripcion="$inscripcion" :tipo="$tipo" />
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>

            @if ($tipo->asksParentIncome())
                <dl class="mt-6 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-3" aria-label="Suma de ingresos declarados">
                    <x-admin.dato etiqueta="Ingresos de la familia">{{ $dinero($ingresos['familia']) }}</x-admin.dato>
                    <x-admin.dato etiqueta="Ingresos del alumno">{{ $dinero($ingresos['alumno']) }}</x-admin.dato>
                    <x-admin.dato etiqueta="Total declarado">{{ $dinero($ingresos['total']) }}</x-admin.dato>
                </dl>
            @endif
        </section>
    @endif

    {{-- Hijos: una tarjeta aparte, y dentro un desplegable por hijo, numerados ("Hijo 2 de 3") para ver cuántos son --}}
    @if ($hijos->isNotEmpty())
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="hijos">
            @php($n++)<x-admin.titulo-de-seccion id="hijos" :numero="$n">Hijos del alumno ({{ $hijos->count() }})</x-admin.titulo-de-seccion>

            {{-- Cada hijo es un desplegable (igual que madre y padre): cerrado se ve "Hijo 2 de 3", su nombre y si hay algo por
                 revisar en su DNI; al tocarlo se abren sus datos y las fotos. Para que arranquen abiertos, agregar `open`. --}}
            <div class="space-y-3">
                @foreach ($hijos as $hijo)
                    @php($pedidosDniHijo = $hijo->person !== null ? $dniPorPersona->get($hijo->person->id, collect()) : collect())
                    @php($hijoSinRevisar = $pedidosDniHijo->filter(fn ($pedido) => $pedido->documento?->status === DocumentStatus::Pendiente)->count())
                    @php($hijoRechazado = $pedidosDniHijo->filter(fn ($pedido) => $pedido->documento?->status === DocumentStatus::Rechazado)->count())
                    @php($hijoQueFalta = $pedidosDniHijo->filter(fn ($pedido) => $pedido->documento === null && $pedido->obligatorio)->count())
                    <details class="group rounded-xl border border-slate-200" aria-label="Hijo {{ $loop->iteration }} de {{ $hijos->count() }}">
                        <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-brand-strong">Hijo {{ $loop->iteration }} de {{ $hijos->count() }}</span>
                                <span class="font-medium text-slate-800">{{ $hijo->person?->full_name ?? 'Sin nombre cargado' }}</span>
                                @if ($hijo->person?->document_number)
                                    <span class="text-sm text-slate-600">· DNI {{ $hijo->person->document_number }}</span>
                                @endif
                            </span>
                            <span class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($hijoSinRevisar > 0)
                                    <x-ui.badge tone="brand">DNI: {{ $hijoSinRevisar }} sin revisar</x-ui.badge>
                                @endif
                                @if ($hijoRechazado > 0)
                                    <x-ui.badge tone="accent">DNI: {{ $hijoRechazado }} rechazado{{ $hijoRechazado === 1 ? '' : 's' }}</x-ui.badge>
                                @endif
                                @if ($hijoQueFalta > 0)
                                    <x-ui.badge tone="accent">DNI: faltan {{ $hijoQueFalta }}</x-ui.badge>
                                @endif
                            </span>
                        </summary>

                        <div class="p-4">
                            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                                <x-admin.dato etiqueta="Nombre">{{ $hijo->person?->full_name }}</x-admin.dato>
                                <x-admin.dato etiqueta="DNI">{{ $hijo->person?->document_number }}</x-admin.dato>
                                <x-admin.dato etiqueta="Nacimiento">{{ $hijo->person?->birth_date ? $hijo->person->birth_date->format('d/m/Y').' ('.$hijo->person->birth_date->age.' años)' : '' }}</x-admin.dato>
                            </dl>
                            @if ($hijo->person !== null)
                                <x-admin.dni :pedidos="$pedidosDniHijo" :inscripcion="$inscripcion" :tipo="$tipo" />
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Documentos: lo que se pide, separado en grupos (alumno, estudios, madre, padre, cada hijo, extra) para revisarlos de corrido --}}
    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="documentos">
        @php($n++)<x-admin.titulo-de-seccion id="documentos" :numero="$n" class="mb-1">Documentos</x-admin.titulo-de-seccion>
        @php($sinRevisar = $documentos->filter(fn ($pedido) => $pedido->documento?->status === DocumentStatus::Pendiente)->count())
        <p class="mb-4 text-sm text-slate-600">
            {{ $sinRevisar === 0 ? 'No hay documentos sin revisar.' : ($sinRevisar === 1 ? '1 documento sin revisar.' : $sinRevisar.' documentos sin revisar.') }}
            (Cuenta también las fotos del DNI, que se revisan arriba junto a los datos de cada persona.)
        </p>

        @if ($errors->has('reason'))
            <p role="alert" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('reason') }}</p>
        @endif

        @if ($documentos->isEmpty())
            <p class="text-sm text-slate-600">Esta inscripción no pide documentos.</p>
        @elseif ($gruposDeDocumentos === [])
            <p class="text-sm text-slate-600">Los únicos documentos que se piden son las fotos del DNI: se revisan arriba, junto a los datos de cada persona.</p>
        @else
            {{-- Un grupo por persona o tema. Se abre solo si falta algo por aprobar; el que está todo aprobado queda cerrado. --}}
            <div class="space-y-3">
                @foreach ($gruposDeDocumentos as $grupo)
                    <details class="group rounded-xl border border-slate-200" @if ($grupo['aprobados'] < $grupo['total']) open @endif>
                        <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                            <span>
                                <span class="font-medium text-slate-800">{{ $grupo['titulo'] }}</span>
                                @if ($grupo['detalle'])
                                    <span class="ml-2 text-sm text-slate-600">{{ $grupo['detalle'] }}</span>
                                @endif
                            </span>
                            <span class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="text-slate-600">{{ $grupo['aprobados'] }} de {{ $grupo['total'] }} aprobados</span>
                                @if ($grupo['sinRevisar'] > 0)
                                    <x-ui.badge tone="brand">{{ $grupo['sinRevisar'] }} sin revisar</x-ui.badge>
                                @endif
                                @if ($grupo['rechazados'] > 0)
                                    <x-ui.badge tone="accent">{{ $grupo['rechazados'] }} rechazado{{ $grupo['rechazados'] === 1 ? '' : 's' }}</x-ui.badge>
                                @endif
                                @if ($grupo['faltan'] > 0)
                                    <x-ui.badge tone="accent">Faltan {{ $grupo['faltan'] }}</x-ui.badge>
                                @endif
                            </span>
                        </summary>

                        <div class="overflow-x-auto px-4 pb-2">
                            <table class="min-w-full text-left text-sm">
                                <caption class="sr-only">Documentos: {{ $grupo['titulo'] }}</caption>
                                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th scope="col" class="py-2 pr-4 font-medium">Documento</th>
                                        <th scope="col" class="py-2 pr-4 font-medium">Estado</th>
                                        <th scope="col" class="py-2 pr-4 font-medium">Archivo</th>
                                        <th scope="col" class="py-2 font-medium">Revisión</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($grupo['pedidos'] as $pedido)
                                        @include('admin.inscripciones._documento', ['pedido' => $pedido, 'inscripcion' => $inscripcion])
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Cuenta de cobro: sin el permiso `ver_cuentas` se ve solo cómo va (titular y últimos 4 dígitos); con el permiso, además, se revisa --}}
    @if ($cuenta !== null || $todasLasBecas->contains(fn ($beca) => $beca->status === ScholarshipStatus::Aprobada))
        <section id="cuenta" class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="cuenta-cobro">
            @php($n++)<x-admin.titulo-de-seccion id="cuenta-cobro" :numero="$n" class="mb-3">Cuenta de cobro</x-admin.titulo-de-seccion>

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

    {{-- Familiares inscriptos: otras inscripciones de esta convocatoria de hermanos (misma madre o padre), de su madre o
         padre, o de sus hijos. Cada fila dice cuál es el vínculo. --}}
    @if ($familiaresInscriptos->isNotEmpty())
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="familiares-inscriptos">
            @php($n++)<x-admin.titulo-de-seccion id="familiares-inscriptos" :numero="$n">Familiares inscriptos</x-admin.titulo-de-seccion>
            <ul class="space-y-2 text-sm">
                @foreach ($familiaresInscriptos as $familiar)
                    @php($otra = $familiar['inscripcion'])
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                        <div>
                            <a href="{{ \App\Services\DetalleAdminService::url($otra, $tipo) }}" class="font-medium text-brand-strong hover:underline">{{ $otra->applicant->full_name ?? $otra->reference }}</a>
                            <span class="text-slate-600">· DNI {{ $otra->applicant->document_number }} · {{ implode(' · ', $familiar['relaciones']) }}</span>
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

    {{-- Historial de becas: lo que cobró en años anteriores (sitio viejo + otras convocatorias de este sitio), de la más
         nueva a la más vieja. La primera fila (la última beca) va resaltada. Qué trae cada fila: HistorialDelAlumnoService. --}}
    @if ($historial->isNotEmpty())
        <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="historial-de-becas">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                @php($n++)<x-admin.titulo-de-seccion id="historial-de-becas" :numero="$n" class="">Historial de becas</x-admin.titulo-de-seccion>
                @if (count($aniosConBecaAprobada) > 0)
                    <p class="text-sm text-slate-600">Beca aprobada en: <span class="font-medium text-slate-900">{{ implode(', ', $aniosConBecaAprobada) }}</span></p>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-3 py-2 font-medium">Año</th>
                            <th scope="col" class="px-3 py-2 font-medium">Beca</th>
                            <th scope="col" class="px-3 py-2 font-medium">Carrera</th>
                            <th scope="col" class="px-3 py-2 font-medium">Cursaba</th>
                            <th scope="col" class="px-3 py-2 font-medium">Institución</th>
                            <th scope="col" class="px-3 py-2 font-medium">Ciudad</th>
                            <th scope="col" class="px-3 py-2 font-medium">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($historial as $fila)
                            <tr @class(['bg-slate-50 font-medium' => $loop->first])>
                                <td class="px-3 py-2">
                                    @if ($fila->url)
                                        <a href="{{ $fila->url }}" class="text-brand-strong hover:underline">{{ $fila->anio }}</a>
                                    @else
                                        {{ $fila->anio }}
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    {{ $fila->tipo === ScholarshipType::Estudio ? 'Estudio' : 'Transporte' }}
                                    @if ($fila->boleto)
                                        <span class="block text-xs font-normal text-slate-500">Boleto: {{ $fila->boleto }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">{{ $fila->carrera ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $fila->anioDeCursada ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $fila->institucion ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $fila->ciudad ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    <x-ui.badge :tone="$fila->estado->tone()">{{ $fila->estado->label() }}</x-ui.badge>
                                    @if ($fila->esDelSitioViejo)
                                        <span class="block text-xs font-normal text-slate-500">Sitio anterior</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Decisión de cada beca: va al final, para decidir recién después de controlar todo lo anterior.
         Un solo formulario, un clic. El sistema guarda solo quién decidió y cuándo. --}}
    @foreach ($becas as $beca)
        {{-- Ojo: acá se usa la forma de una línea de php; si se escribe en bloque, Blade lo confunde con el php de una línea de "Familiares inscriptos". --}}
        @php($sePuedeDecidir = in_array($beca->status, ScholarshipStatus::enviadas(), true))
        {{-- Si la validación falló en el formulario de esta beca, se muestran sus errores y lo que escribió. --}}
        @php($esteFormulario = (int) old('beca') === $beca->id)

        <section id="beca-{{ $beca->id }}" class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="decision-{{ $beca->id }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                @php($n++)<x-admin.titulo-de-seccion id="decision-{{ $beca->id }}" :numero="$n" class="">Decisión · {{ $beca->scholarship->name }}</x-admin.titulo-de-seccion>
                <x-ui.badge :tone="$beca->status->tone()">{{ $beca->status->label() }}</x-ui.badge>
            </div>

            @can(UserPermission::DecidirBecas->value)
                @if ($sePuedeDecidir)
                    <form method="POST" action="{{ route('admin.becas.decidir', [$inscripcion, $beca]) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="beca" value="{{ $beca->id }}">

                        <div>
                            <label for="observacion-{{ $beca->id }}" class="block text-sm font-medium text-slate-700">Observación para el alumno</label>
                            <p class="mb-1 text-xs text-slate-500">
                                La ve en su panel y le llega por mail. Obligatoria si pedís correcciones (qué tiene que corregir) o rechazás (el motivo).
                                @if ($rechazados->isNotEmpty())
                                    Si pedís correcciones, con los documentos rechazados alcanza: se agregan solos y lo que escribas acá se suma.
                                @endif
                            </p>
                            <textarea id="observacion-{{ $beca->id }}" name="observation" rows="3" maxlength="1000"
                                      class="w-full rounded-lg border border-slate-300 p-2 text-sm">{{ $esteFormulario ? old('observation') : $beca->comentarioDelAdministrador() }}</textarea>
                            @if ($rechazados->isNotEmpty())
                                <div class="mt-2 rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                                    <p class="font-medium">Al pedir correcciones, al mail y al panel del alumno se le agrega:</p>
                                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                        @foreach ($rechazados as $rechazado)
                                            <li>{{ $rechazado->tipo->name }}@if ($rechazado->sujeto !== \App\Enums\DocumentSubject::Alumno && $rechazado->persona?->full_name) de {{ $rechazado->persona->full_name }}@endif: {{ $rechazado->documento->rejection_reason ?: 'sin motivo' }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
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
                            {{-- Con documentos rechazados no se aprueba (el servidor también lo impide): primero hay que pedir correcciones. --}}
                            <button type="submit" name="decision" value="{{ ScholarshipStatus::Aprobada->value }}"
                                    @if ($rechazados->isNotEmpty()) disabled title="Hay documentos rechazados: pedí correcciones al alumno antes de aprobar" @endif
                                    class="rounded-lg bg-brand-strong px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-40">Aprobar</button>
                            <button type="submit" name="decision" value="{{ ScholarshipStatus::Incompleta->value }}"
                                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Pedir correcciones</button>
                            <button type="submit" name="decision" value="{{ ScholarshipStatus::Rechazada->value }}"
                                    class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Rechazar</button>
                        </div>
                        @if ($rechazados->isNotEmpty())
                            <p class="text-xs text-amber-800">No se puede aprobar mientras haya documentos rechazados.</p>
                        @endif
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

    {{-- Una imagen agrandada sobre la página (se cierra tocando afuera o con Esc), para mirar el detalle sin salir. --}}
    <div x-show="ampliada" x-cloak x-transition.opacity @click="ampliada = null"
         class="fixed inset-0 z-[60] flex cursor-zoom-out items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-label="Documento ampliado">
        <img x-bind:src="ampliada" alt="Documento ampliado" class="max-h-full max-w-full rounded-lg bg-white object-contain shadow-xl">
    </div>
    </div>
</x-admin-layout>
