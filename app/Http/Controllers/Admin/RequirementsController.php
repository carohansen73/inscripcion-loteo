<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentAppliesTo;
use App\Enums\ScholarshipType;
use App\Exceptions\RequirementChangeNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RequirementListRequest;
use App\Http\Requests\Admin\SaveRequirementRequest;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Services\GestionDeRequisitosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Requisitos de documentos: qué se pide a cada beca, a quién y en qué paso del formulario. Todas las rutas exigen el
 * permiso `gestionar_requisitos` (lo da el superadmin, por usuario; ver routes/web.php). La lógica y las reglas, en
 * `GestionDeRequisitosService`.
 */
class RequirementsController extends Controller
{
    public function index(RequirementListRequest $request, GestionDeRequisitosService $requisitos): View
    {
        $beca = $request->beca();

        return view('admin.requisitos.index', [
            'beca' => $beca,
            'becas' => ScholarshipType::cases(),
            'requisitos' => $requisitos->listar($beca),
            'servicio' => $requisitos,
        ]);
    }

    public function create(): View
    {
        return view('admin.requisitos.formulario', $this->datosDelFormulario(null));
    }

    public function store(SaveRequirementRequest $request, GestionDeRequisitosService $requisitos): RedirectResponse
    {
        [$beca, $sujeto, $paso] = $request->lugar();

        $requisito = $requisitos->crear($request->user(), [
            ...$request->validated(),
            'beca' => $beca,
            'sujeto' => $sujeto,
            'paso' => $paso,
        ]);

        return redirect()->route('admin.requisitos.index', ['beca' => $beca->value])
            ->with('status', 'Listo: agregamos el requisito «'.$requisito->documentType->name.'».');
    }

    public function edit(DocumentRequirement $requirement, GestionDeRequisitosService $requisitos): View
    {
        return view('admin.requisitos.formulario', $this->datosDelFormulario($requirement) + [
            'descripcion' => $requisitos->descripcion($requirement),
        ]);
    }

    public function update(SaveRequirementRequest $request, DocumentRequirement $requirement, GestionDeRequisitosService $requisitos): RedirectResponse
    {
        $requisitos->actualizar($request->user(), $requirement, $request->validated());

        return redirect()->route('admin.requisitos.index', ['beca' => $requirement->scholarship->code])
            ->with('status', 'Listo: guardamos el requisito «'.$requirement->documentType->name.'».');
    }

    public function destroy(Request $request, DocumentRequirement $requirement, GestionDeRequisitosService $requisitos): RedirectResponse
    {
        $beca = $requirement->scholarship->code;
        $nombre = $requirement->documentType->name;

        try {
            $requisitos->eliminar($request->user(), $requirement);
        } catch (RequirementChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.requisitos.index', ['beca' => $beca])->with('status', "Listo: dejamos de pedir «{$nombre}» (los documentos ya subidos quedan guardados).");
    }

    /**
     * Lo que necesita el formulario: el requisito (null al agregar), los documentos que se pueden pedir y las
     * combinaciones de beca, persona y paso que el formulario tiene.
     *
     * @return array<string, mixed>
     */
    private function datosDelFormulario(?DocumentRequirement $requisito): array
    {
        return [
            'requisito' => $requisito?->load(['documentType', 'scholarship']),
            'tipos' => DocumentType::orderBy('name')->get(),
            'becas' => ScholarshipType::cases(),
            'cuando' => DocumentAppliesTo::cases(),
        ];
    }
}
