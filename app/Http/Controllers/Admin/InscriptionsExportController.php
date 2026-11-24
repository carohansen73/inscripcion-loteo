<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportInscriptionsRequest;
use App\Models\Call;
use App\Services\AuditoriaService;
use App\Services\ExportacionInscripcionesService;
use App\Services\XlsxService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Informe de inscripciones (Excel): todas las enviadas de la convocatoria, o las que filtre el administrador (por beca,
 * por estado, con o sin cuenta). La ruta exige el permiso `ver_inscripciones`. Lleva datos personales pero ningún CBU.
 * Cada descarga queda en la auditoría (quién, cuántas filas y con qué filtros), sin datos del alumno. Qué entra y qué
 * columnas lleva: `ExportacionInscripcionesService`.
 */
class InscriptionsExportController extends Controller
{
    public function index(ExportInscriptionsRequest $request, ExportacionInscripcionesService $exportacion): View
    {
        $filtros = $request->filtros();

        return view('admin.exportar-inscripciones.index', [
            'filtros' => $filtros,
            'cantidad' => $exportacion->contar($filtros),
            'columnas' => $exportacion->cabeceras($filtros['beca'] ?? null),
            'estados' => ScholarshipStatus::enviadas(),
            'becas' => ScholarshipType::cases(),
        ]);
    }

    public function download(ExportInscriptionsRequest $request, ExportacionInscripcionesService $exportacion, XlsxService $excel, AuditoriaService $auditoria): StreamedResponse
    {
        $filtros = $request->filtros();

        $auditoria->registrar(AuditEvent::InscripcionesExportadas, $request->user(), null, [
            'filas' => $exportacion->contar($filtros),
            'beca' => $filtros['beca'] ?? 'todas',
            'estado' => $filtros['estado'] ?? 'todos',
            'cuenta' => $filtros['cuenta'] ?? 'todas',
        ]);

        $nombre = 'inscripciones-'.(Call::current()?->year ?? 'sin-convocatoria').'-'.now()->format('Y-m-d').'.xlsx';

        return $excel->descargar($nombre, $exportacion->cabeceras($filtros['beca'] ?? null), $exportacion->filas($filtros));
    }
}
