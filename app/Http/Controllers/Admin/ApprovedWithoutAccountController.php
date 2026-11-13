<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchListRequest;
use App\Services\AprobadasSinCuentaService;
use Illuminate\View\View;

/**
 * "Aprobadas sin cuenta": inscripciones con una beca aprobada cuyo alumno todavía no cargó su cuenta de cobro.
 * Lo ve quien tiene el permiso `ver_inscripciones` (ruta en routes/web.php); no muestra ningún CBU.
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
}
