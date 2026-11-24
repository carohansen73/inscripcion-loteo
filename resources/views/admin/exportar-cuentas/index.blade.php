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
            <p class="mt-1 text-xs text-slate-500">Si elegís una beca, el archivo trae solo a quienes tienen esa inscripciónaprobada. Si un alumno tiene aprobadas las dos becas, va en una sola fila y la columna "Becas aprobadas" dice cuáles son.</p>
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
            <li>
                Excel puede mostrar mal el CBU (como <code>1,4E+21</code>) y perder dígitos si abrís el CSV con doble clic.
                <button type="button" x-data x-on:click="$dispatch('open-modal', 'ver-cbu-en-excel')"
                        class="ml-1 inline-flex items-center gap-1 align-middle font-semibold text-amber-950 underline hover:no-underline">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" /></svg>
                    Cómo verlo completo
                </button>
            </li>
            <li>Cada descarga queda registrada (quién, cuándo y cuántas filas).</li>
        </ul>
    </section>
    {{-- Explicación para ver el CBU completo en Excel (se abre con el botón "Cómo verlo completo" de los cuidados). --}}
    <x-modal name="ver-cbu-en-excel" maxWidth="xl" focusable>
        <div class="p-6 text-sm text-slate-700">
            <h2 class="text-lg font-semibold text-slate-800">Cómo ver el CBU completo en Excel</h2>
            <p class="mt-2">
               No hagas doble clic en el archivo para verlo. Hacé lo siguiente:
            </p>
            <ol class="mt-3 list-decimal space-y-2 pl-5">
                <li>Abrí un Excel en blanco y andá a <strong>Datos → Desde texto (o CSV)</strong>.</li>
                <li>Elegí el archivo descargado. Si se abre el asistente de tres pasos:
                    <ul class="mt-1 list-disc space-y-1 pl-5">
                        <li><strong>Paso 1:</strong> elegí <strong>Delimitados</strong> y, si hay origen del archivo, <strong>UTF-8</strong>.</li>
                        <li><strong>Paso 2:</strong> tildá <strong>Punto y coma</strong> como separador.</li>
                        <li><strong>Paso 3:</strong> hacé clic en el título de la columna del CBU, elegí <strong>Texto</strong> en "Formato de los datos en columnas" y tocá <strong>Finalizar</strong>.</li>
                    </ul>
                </li>
                <li>Si en cambio ves la ventana de vista previa, poné <strong>Detección del tipo de datos → No detectar los tipos de datos</strong> y tocá <strong>Cargar</strong>.</li>
            </ol>
            <p class="mt-3">Los 22 números tienen que verse completos. También sirven el <strong>Bloc de notas</strong> o importarlo en Google Sheets sin convertir texto a números.</p>
            <p class="mt-3 rounded-lg bg-slate-50 p-3 text-xs">
                El archivo descargado no está dañado: para cargarlo en el sistema de subsidios usá el CSV tal cual se bajó.
                No lo abras con Excel y lo guardes de nuevo: ahí sí se pierden dígitos.
            </p>
            <div class="mt-5 text-right">
                <button type="button" x-on:click="$dispatch('close-modal', 'ver-cbu-en-excel')"
                        class="rounded-xl bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Entendido</button>
            </div>
        </div>
    </x-modal>
</x-admin-layout>
