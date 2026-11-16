{{--
    Aprobadas sin cuenta: inscripciones de la convocatoria actual con alguna beca aprobada cuyo alumno todavía no
    tiene una cuenta de cobro que sirva (no cargó ninguna, o la que cargó fue rechazada). Sirve para reclamarles el
    CBU antes de pagar (se muestran el email y el teléfono).
    No muestra ningún CBU. Una fila por inscripción: la cuenta es una sola para todas sus becas.
    Dónde tocar: columnas y filtros acá; la consulta y las columnas del Excel en App\Services\AprobadasSinCuentaService.
--}}
@use('App\Enums\ScholarshipType')

<x-admin-layout titulo="Aprobadas sin cuenta">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Alumnos con una beca aprobada que todavía no tienen una cuenta de cobro que sirva: no cargaron ninguna, o la que
        cargaron fue rechazada. Es una sola cuenta para todas sus becas. Los que llevan más tiempo esperando están primero.
    </p>

    <p class="mb-4 text-sm font-medium text-slate-700">
        {{ $total === 0 ? 'Todas las inscripciones aprobadas tienen una cuenta que sirve.' : ($total === 1 ? 'Falta 1 inscripción.' : 'Faltan '.$total.' inscripciones.') }}
    </p>

    <form method="GET" action="{{ route('admin.aprobadas-sin-cuenta') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[2fr_1fr_auto]">
        <div>
            <label for="buscar" class="mb-1 block text-xs font-medium text-slate-600">Buscar</label>
            <x-ui.input id="buscar" name="buscar" :value="$filtros['buscar'] ?? ''" maxlength="100" placeholder="DNI, CUIL, nombre, apellido o email" />
        </div>

        <div>
            <label for="beca" class="mb-1 block text-xs font-medium text-slate-600">Beca aprobada</label>
            <x-ui.select id="beca" name="beca">
                <option value="">Todas</option>
                @foreach (ScholarshipType::cases() as $tipo)
                    <option value="{{ $tipo->value }}" @selected(($filtros['beca'] ?? null) === $tipo->value)>{{ $tipo->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Filtrar</x-ui.button>
            @if ($filtros !== [])
                <a href="{{ route('admin.aprobadas-sin-cuenta') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.aprobadas-sin-cuenta.exportar', $filtros) }}" class="rounded-xl bg-white px-4 py-2 text-sm font-medium text-brand-strong shadow-sm hover:bg-slate-50">Descargar Excel</a>
        <p class="text-xs text-slate-500">
            Baja todas las que coinciden con el filtro actual, no solo esta página. Lleva nombre, DNI, email y teléfono (ningún CBU): tratalo como dato personal.
        </p>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Inscripciones aprobadas que todavía no cargaron la cuenta de cobro</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Alumno</th>
                    <th scope="col" class="px-4 py-3 font-medium">DNI</th>
                    <th scope="col" class="px-4 py-3 font-medium">Becas aprobadas</th>
                    <th scope="col" class="px-4 py-3 font-medium">Cuenta</th>
                    <th scope="col" class="px-4 py-3 font-medium">Aprobada el</th>
                    <th scope="col" class="px-4 py-3 font-medium">Contacto</th>
                    <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Ver</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($filas as $inscripcion)
                    @php
                        $persona = $inscripcion->applicant;
                        $aprobadas = $inscripcion->scholarships;
                        $desde = $aprobadas->pluck('decided_at')->filter()->min();
                    @endphp
                    <tr>
                        <td class="px-4 py-3">{{ $persona->full_name ?? 'Sin nombre cargado' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $persona->document_number }}</td>
                        <td class="px-4 py-3">
                            <span class="flex flex-wrap gap-2">
                                @foreach ($aprobadas as $beca)
                                    <x-ui.badge tone="brand">{{ $beca->scholarship->name }}</x-ui.badge>
                                @endforeach
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($inscripcion->paymentAccount)
                                <x-ui.badge tone="accent">Rechazada</x-ui.badge>
                                @if ($inscripcion->paymentAccount->rejection_reason)
                                    <p class="mt-1 max-w-xs text-xs text-slate-600">{{ $inscripcion->paymentAccount->rejection_reason }}</p>
                                @endif
                            @else
                                <x-ui.badge tone="neutral">Sin cargar</x-ui.badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $desde?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $persona->user?->email ?? $persona->email ?? '—' }}
                            @if ($persona->phone)
                                <br>{{ $persona->phone }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.inscripciones.ver', $inscripcion) }}#cuenta" class="font-medium text-brand-strong hover:underline">
                                Ver<span class="sr-only"> la inscripción de {{ $persona->full_name ?? $persona->document_number }}</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                            {{ $filtros === [] ? 'No hay aprobadas sin cuenta.' : 'No hay inscripciones que coincidan con la búsqueda.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $filas->links() }}</div>
</x-admin-layout>
