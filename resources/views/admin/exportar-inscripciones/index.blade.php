{{--
    Exportar inscripciones: descarga un archivo de Excel (.xlsx) con las inscripciones enviadas de la convocatoria
    actual, una fila por inscripción, filtrable por beca (Estudio, Transporte o las dos), estado y cuenta de cobro.
    Sirve para informes y para sacar las aprobadas (con o sin cuenta). No lleva ningún CBU.
    Esta pantalla actualiza solo la cantidad de filas; el archivo se baja con el botón.
    Dónde tocar: filtros y columnas en App\Services\ExportacionInscripcionesService; el archivo, en InscriptionsExportController.
--}}
<x-admin-layout titulo="Exportar inscripciones">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Descargá las inscripciones <strong>enviadas</strong> de la convocatoria vigente (los borradores no entran). Va
        <strong>una fila por inscripción</strong>, con el estado de cada beca y de la cuenta de cobro, así que en una sola
        descarga podés filtrar después en Excel. Sin ningún filtro salen todas. Si elegís una sola beca, el archivo lleva solo las columnas de esa beca.
    </p>

    <form method="GET" action="{{ route('admin.exportar-inscripciones') }}" class="mb-6 rounded-2xl bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-3">
            <div>
                <label for="beca" class="mb-1 block text-xs font-medium text-slate-600">Beca</label>
                <x-ui.select id="beca" name="beca">
                    <option value="">Todas</option>
                    @foreach ($becas as $tipo)
                        <option value="{{ $tipo->value }}" @selected(($filtros['beca'] ?? null) === $tipo->value)>Solo {{ $tipo->label() }} (o con las dos)</option>
                    @endforeach
                    <option value="ambas" @selected(($filtros['beca'] ?? null) === 'ambas')>Las que pidieron las dos becas</option>
                </x-ui.select>
            </div>

            <div>
                <label for="estado" class="mb-1 block text-xs font-medium text-slate-600">Estado</label>
                <x-ui.select id="estado" name="estado">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->value }}" @selected(($filtros['estado'] ?? null) === $estado->value)>{{ $estado->label() }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div>
                <label for="cuenta" class="mb-1 block text-xs font-medium text-slate-600">Cuenta de cobro</label>
                <x-ui.select id="cuenta" name="cuenta">
                    <option value="">Con o sin cuenta</option>
                    <option value="con" @selected(($filtros['cuenta'] ?? null) === 'con')>Con cuenta que sirve</option>
                    <option value="sin" @selected(($filtros['cuenta'] ?? null) === 'sin')>Sin cuenta (no cargó o se la rechazaron)</option>
                </x-ui.select>
            </div>
        </div>

        <p class="mt-2 text-xs text-slate-500">
            "Solo Estudio" incluye a quien pidió también Transporte. El estado se mira en la beca elegida; con las dos becas,
            las dos tienen que estar en ese estado; sin beca elegida, alcanza con que alguna lo esté.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <x-ui.button type="submit">Ver cantidad</x-ui.button>
            <a href="{{ route('admin.exportar-inscripciones.descargar', $filtros) }}" class="rounded-xl bg-brand px-4 py-3 text-sm font-medium text-white hover:opacity-90">Descargar Excel</a>
            @if ($filtros !== [])
                <a href="{{ route('admin.exportar-inscripciones') }}" class="rounded-xl px-3 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="que-incluye">
        <h2 id="que-incluye" class="mb-3 text-base font-semibold text-slate-800">Qué incluye</h2>

        <p class="mb-4 text-sm font-medium text-slate-700">
            {{ $cantidad === 0 ? 'No hay inscripciones con esos filtros.' : ($cantidad === 1 ? 'El archivo tendría 1 fila.' : 'El archivo tendría '.$cantidad.' filas.') }}
        </p>

        <p class="mb-1 text-xs font-medium text-slate-500">Columnas</p>
        <p class="text-sm text-slate-700">{{ implode(' · ', $columnas) }}</p>
    </section>

    <section class="rounded-2xl bg-amber-50 p-6 text-sm text-amber-900" aria-labelledby="cuidados">
        <h2 id="cuidados" class="mb-2 text-base font-semibold">Cuidados</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li>El archivo tiene <strong>datos personales</strong> (DNI, CUIL, email, teléfono): no lo mandes por mail ni lo dejes en una carpeta compartida.</li>
            <li>
                No lleva ningún CBU. Para cargar las cuentas en el sistema de subsidios está "Exportar cuentas"
                @can(App\Enums\UserPermission::ExportarCuentas->value)
                    (<a href="{{ route('admin.exportar-cuentas') }}" class="font-medium underline">ir ahí</a>),
                @endcan
                que pide otro permiso.
            </li>
            <li>Cada descarga queda registrada (quién, cuándo, cuántas filas y con qué filtros).</li>
        </ul>
    </section>
</x-admin-layout>
