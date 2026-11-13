<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchListRequest;
use App\Services\NoInscriptosService;
use Illuminate\View\View;

/**
 * "No inscriptos": alumnos registrados que todavía no pidieron ninguna beca en la convocatoria actual.
 * Lo ve quien tiene el permiso `ver_inscripciones` (ruta en routes/web.php).
 */
class NotEnrolledController extends Controller
{
    public function index(SearchListRequest $request, NoInscriptosService $noInscriptos): View
    {
        return view('admin.no-inscriptos.index', [
            'filas' => $noInscriptos->listar($request->filtros()),
            'filtros' => $request->filtros(),
        ]);
    }
}
