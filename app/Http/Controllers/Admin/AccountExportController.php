<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchListRequest;
use App\Models\Call;
use App\Services\AprobadasSinCuentaService;
use App\Services\CsvService;
use App\Services\ExportacionCuentasService;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación de las cuentas de cobro (CSV) para pasarlas al sistema de subsidios. La ruta exige el permiso
 * `exportar_cuentas`: el archivo lleva los CBU en claro de todos. Cada descarga queda en el log (quién, cuántas
 * filas y qué beca), sin ningún dato del alumno. Qué entra y qué columnas lleva: `ExportacionCuentasService`.
 */
class AccountExportController extends Controller
{
    public function index(SearchListRequest $request, ExportacionCuentasService $exportacion, AprobadasSinCuentaService $sinCuenta): View
    {
        $beca = $request->filtros()['beca'] ?? null;

        return view('admin.exportar-cuentas.index', [
            'beca' => $beca,
            'cantidad' => $exportacion->contar($beca),
            'columnas' => ExportacionCuentasService::CABECERAS,
            'sinCuenta' => $sinCuenta->contar(),
        ]);
    }

    public function download(SearchListRequest $request, ExportacionCuentasService $exportacion, CsvService $csv): StreamedResponse
    {
        $beca = $request->filtros()['beca'] ?? null;

        Log::info('Exportación de cuentas de cobro', [
            'usuario_id' => $request->user()->id,
            'filas' => $exportacion->contar($beca),
            'beca' => $beca ?? 'todas',
        ]);

        $nombre = 'cuentas-de-cobro-'.(Call::current()?->year ?? 'sin-convocatoria').'-'.now()->format('Y-m-d').'.csv';

        return $csv->descargar($nombre, ExportacionCuentasService::CABECERAS, $exportacion->filas($beca));
    }
}
