<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchListRequest;
use App\Models\InscriptionScholarship;
use App\Services\BorradoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Borradores: inscripciones que el alumno empezó y no envió. Ver el listado exige el permiso `ver_borradores`
 * y habilitar uno (que el alumno lo complete y envíe tras el cierre), `habilitar_borradores`; hoy los tiene
 * solo el superadmin. Las rutas en routes/web.php.
 */
class DraftsController extends Controller
{
    public function index(SearchListRequest $request, BorradoresService $borradores): View
    {
        return view('admin.borradores.index', [
            'filas' => $borradores->listar($request->filtros()),
            'filtros' => $request->filtros(),
        ]);
    }

    public function enable(Request $request, InscriptionScholarship $scholarship, BorradoresService $borradores): RedirectResponse
    {
        Gate::authorize('habilitar', $scholarship);

        $borradores->habilitar($scholarship, $request->user());

        return back()->with('status', 'Listo: el alumno ya puede completar y enviar su inscripción. Le avisamos por mail.');
    }
}
