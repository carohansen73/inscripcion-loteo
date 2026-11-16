<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchListRequest;
use App\Models\Call;
use App\Services\AprobadasSinCuentaService;
use App\Services\AuditoriaService;
use App\Services\XlsxService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Aprobadas sin cuenta": inscripciones con una beca aprobada cuyo alumno todavía no cargó su cuenta de cobro.
 * Lo ve (y lo exporta a Excel, con los mismos filtros) quien tiene el permiso `ver_inscripciones` (rutas en
 * routes/web.php); no muestra ni exporta ningún CBU. La descarga queda en la auditoría, sin datos del alumno.
 */
class ApprovedWithoutAccountController extends Controller
{
    public function index(SearchListRequest $request, AprobadasSinCuentaService $aprobadas): View
    {
        return view('admin.aprobadas-sin-cuenta.index', [
            'filas' => $aprobadas->listar($request->filtros()),
            'filtros' => $request->filtros(),
            'total' => $aprobadas->contar(),
        ]);
    }

    public function export(SearchListRequest $request, AprobadasSinCuentaService $aprobadas, XlsxService $excel, AuditoriaService $auditoria): StreamedResponse
    {
        $filtros = $request->filtros();

        $auditoria->registrar(AuditEvent::AprobadasSinCuentaExportadas, $request->user(), null, [
            'filas' => $aprobadas->contar($filtros),
            'beca' => $filtros['beca'] ?? 'todas',
            'con_busqueda' => isset($filtros['buscar']),
        ]);

        $nombre = 'aprobadas-sin-cuenta-'.(Call::current()?->year ?? 'sin-convocatoria').'-'.now()->format('Y-m-d').'.xlsx';

        return $excel->descargar($nombre, AprobadasSinCuentaService::CABECERAS, $aprobadas->filas($filtros));
    }
}
