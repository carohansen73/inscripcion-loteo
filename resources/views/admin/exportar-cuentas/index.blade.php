{{--
    Exportar cuentas: descarga un CSV con las cuentas de cobro de la convocatoria actual (una fila por inscripción
    con beca aprobada y cuenta vigente), para pasarlas al sistema de subsidios. Lleva los CBU en claro: solo entra
    quien tiene el permiso `exportar_cuentas`, y cada descarga queda en el log.
    Esta pantalla no muestra ningún CBU: solo cuántas filas tendría el archivo.
    Dónde tocar: columnas y qué entra, en App\Services\ExportacionCuentasService; el archivo, en AccountExportController.
--}}
@use('App\Enums\ScholarshipType')

<x-admin-layout titulo="Exportar cuentas">
    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Descargá las cuentas de cobro de la convocatoria vigente para cargarlas en el sistema de subsidios.
        Va <strong>una fila por inscripción</strong> con su cuenta vigente (si cambió de cuenta, la anterior no va),
        <strong>verificada o no</strong>. Quedan afuera las cuentas rechazadas y las inscripciones sin cuenta.
    </p>

    <form method="GET" action="{{ route('admin.exportar-cuentas.descargar') }}" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[1fr_auto]">
        <div>
            <label for="beca" class="mb-1 block text-xs font-medium text-slate-600">Beca aprobada</label>
            <x-ui.select id="beca" name="beca" class="sm:max-w-xs">
                <option value="">Todas</option>
                @foreach (ScholarshipType::cases() as $tipo)
                    <option value="{{ $tipo->value }}" @selected($beca === $tipo->value)>{{ $tipo->label() }}</option>
                @endforeach
            </x-ui.select>
            <p class="mt-1 text-xs text-slate-500">Con una beca elegida solo van los que la tienen aprobada (la columna "Becas aprobadas" lista todas las suyas).</p>
        </div>

        <div class="flex items-end gap-2">
            <x-ui.button type="submit">Descargar CSV</x-ui.button>
        </div>
    </form>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm" aria-labelledby="que-incluye">
        <h2 id="que-incluye" class="mb-3 text-base font-semibold text-slate-800">Qué incluye</h2>

        <p class="mb-2 text-sm font-medium text-slate-700">
            {{ $cantidad === 0 ? 'No hay cuentas para exportar todavía.' : ($cantidad === 1 ? 'El archivo tendría 1 fila.' : 'El archivo tendría '.$cantidad.' filas.') }}
        </p>

        @if ($sinCuenta > 0)
            <p class="mb-4 text-sm text-slate-600">
                Quedan afuera {{ $sinCuenta === 1 ? '1 inscripción aprobada' : $sinCuenta.' inscripciones aprobadas' }} sin una cuenta que sirva:
                <a href="{{ route('admin.aprobadas-sin-cuenta') }}" class="font-medium text-brand-strong hover:underline">ver quiénes son</a>.
            </p>
        @endif

        <p class="mb-1 text-xs font-medium text-slate-500">Columnas</p>
        <p class="text-sm text-slate-700">{{ implode(' · ', $columnas) }}</p>
    </section>

    <section class="rounded-2xl bg-amber-50 p-6 text-sm text-amber-900" aria-labelledby="cuidados">
        <h2 id="cuidados" class="mb-2 text-base font-semibold">Cuidados</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li>El archivo tiene los <strong>CBU completos</strong>: no lo mandes por mail ni lo dejes en una carpeta compartida. Borralo cuando lo hayas cargado.</li>
            <li>Si lo abrís con <strong>Excel</strong>, el CBU (22 números) puede verse como <code>1,4E+21</code> y perder dígitos al guardarlo. Para verlo, importá el archivo y marcá esa columna como <em>Texto</em>; para cargarlo en el otro sistema usá el CSV tal cual se descargó.</li>
            <li>Cada descarga queda registrada (quién, cuándo y cuántas filas).</li>
        </ul>
    </section>
</x-admin-layout>
