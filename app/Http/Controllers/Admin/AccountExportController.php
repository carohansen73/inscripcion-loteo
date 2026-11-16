<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchListRequest;
use App\Models\Call;
use App\Services\AprobadasSinCuentaService;
use App\Services\AuditoriaService;
use App\Services\CsvService;
use App\Services\ExportacionCuentasService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación de las cuentas de cobro (CSV) para pasarlas al sistema de subsidios. La ruta exige el permiso
 * `exportar_cuentas`: el archivo lleva los CBU en claro de todos. Cada descarga queda en la auditoría (quién, cuántas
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

    public function download(SearchListRequest $request, ExportacionCuentasService $exportacion, CsvService $csv, AuditoriaService $auditoria): StreamedResponse
    {
        $beca = $request->filtros()['beca'] ?? null;

        $auditoria->registrar(AuditEvent::CuentasExportadas, $request->user(), null, [
            'filas' => $exportacion->contar($beca),
            'beca' => $beca ?? 'todas',
        ]);

        $nombre = 'cuentas-de-cobro-'.(Call::current()?->year ?? 'sin-convocatoria').'-'.now()->format('Y-m-d').'.csv';

        return $csv->descargar($nombre, ExportacionCuentasService::CABECERAS, $exportacion->filas($beca));
    }
}
