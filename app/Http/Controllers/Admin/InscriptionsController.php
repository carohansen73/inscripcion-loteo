<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InscriptionListRequest;
use App\Models\Inscription;
use App\Models\Institution;
use App\Models\Scholarship;
use App\Services\BandejaService;
use App\Services\DetalleAdminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Inscripciones en el panel de administración: un listado para Estudio, otro para Transporte y el detalle
 * de cada una. El acceso lo controla el permiso `ver_inscripciones` en routes/web.php, y el detalle
 * además la policy (`InscriptionPolicy::verComoAdministrador`: solo las ya enviadas).
 */
class InscriptionsController extends Controller
{
    public function study(InscriptionListRequest $request, BandejaService $bandeja): View
    {
        return $this->listado($request, $bandeja, ScholarshipType::Estudio, 'admin.inscripciones.estudio');
    }

    public function transport(InscriptionListRequest $request, BandejaService $bandeja): View
    {
        return $this->listado($request, $bandeja, ScholarshipType::Transporte, 'admin.inscripciones.transporte');
    }

    /**
     * La ficha de una inscripción, de UNA beca: `?beca=study` o `?beca=transport` (sin eso, la de Estudio si la pidió).
     */
    public function show(Request $request, Inscription $inscription, DetalleAdminService $detalle): View
    {
        Gate::authorize('verComoAdministrador', $inscription);

        $tipo = ScholarshipType::tryFrom((string) $request->query('beca'));

        return view('admin.inscripciones.show', ['inscripcion' => $inscription] + $detalle->armar($inscription, $tipo));
    }

    private function listado(InscriptionListRequest $request, BandejaService $bandeja, ScholarshipType $tipo, string $ruta): View
    {
        $beca = Scholarship::where('code', $tipo->value)->firstOrFail();

        return view('admin.inscripciones.index', [
            'beca' => $beca,
            'tipo' => $tipo,
            'ruta' => $ruta,
            'filas' => $bandeja->listar($beca, $request->filtros()),
            'filtros' => $request->filtros(),
            'estados' => ScholarshipStatus::enviadas(),
            'cantidades' => $bandeja->contarPorEstado($beca),
            'revisores' => $bandeja->revisores($beca),
            'instituciones' => Institution::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
