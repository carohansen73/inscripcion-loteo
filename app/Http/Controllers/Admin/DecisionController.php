<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecideScholarshipRequest;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Services\DecisionService;
use App\Services\DetalleAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Decidir una beca desde el detalle de la inscripción: aprobarla, pedir correcciones o rechazarla. La ruta exige
 * el permiso `decidir_becas`; acá se controla además que la beca sea de esa inscripción y esté enviada (policy).
 */
class DecisionController extends Controller
{
    public function store(DecideScholarshipRequest $request, Inscription $inscription, InscriptionScholarship $scholarship, DecisionService $decision): RedirectResponse
    {
        abort_unless($scholarship->inscription_id === $inscription->id, 404);

        Gate::authorize('decidir', $scholarship);

        try {
            $decision->decidir(
                $scholarship,
                $request->user(),
                $request->decision(),
                $request->validated('observation'),
                $request->validated('internal_note'),
            );
        } catch (ValidationException $error) {
            // Por ejemplo, aprobar con documentos rechazados: se avisa en la ventana del panel, no en el pie de la página.
            return redirect()
                ->to(DetalleAdminService::url($inscription, $scholarship->scholarship->type(), 'beca-'.$scholarship->id))
                ->with('error', $error->validator->errors()->first());
        }

        return redirect()
            ->to(DetalleAdminService::url($inscription, $scholarship->scholarship->type(), 'beca-'.$scholarship->id))
            ->with('status', 'Decisión guardada.');
    }
}
