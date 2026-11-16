<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuditListRequest;
use App\Services\AuditoriaService;
use Illuminate\View\View;

/**
 * Auditoría: quién hizo cada cambio importante (usuarios, roles, permisos, fechas de las convocatorias y descargas con
 * datos). Solo lectura. La ruta exige el permiso `ver_auditoria` (ver routes/web.php); la lógica, en `AuditoriaService`.
 */
class AuditController extends Controller
{
    public function index(AuditListRequest $request, AuditoriaService $auditoria): View
    {
        return view('admin.auditoria.index', [
            'registros' => $auditoria->listar($request->filtros()),
            'filtros' => $request->filtros(),
            'eventos' => AuditEvent::cases(),
            'auditoria' => $auditoria,
        ]);
    }
}
