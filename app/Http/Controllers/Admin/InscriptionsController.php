<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InscriptionListRequest;
use App\Models\Institution;
use App\Models\Scholarship;
use App\Services\BandejaService;
use Illuminate\View\View;

/**
 * Listados de inscripciones del panel de administración: uno para Estudio y otro para Transporte.
 * El acceso lo controla el permiso `ver_inscripciones` en routes/web.php.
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
            'instituciones' => Institution::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
