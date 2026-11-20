<?php

namespace App\Http\Controllers\Api;

use App\Enums\FamilySlot;
use App\Enums\HouseholdRelationship;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\FamilyMemberRequest;
use App\Http\Resources\FamilyMemberResource;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Services\FamiliaService;
use App\Services\InscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * API de madre (o tutora) y padre (o tutor):
 *  - GET /api/inscription/family/{madre|padre|progenitor}  → lo ya cargado (vacío si no hay nada)
 *  - PUT /api/inscription/family/{madre|padre|progenitor}  → lo guarda
 * `progenitor` es el casillero de Transporte, donde el alumno elige si carga a su madre o a su padre.
 *
 * Siempre trabaja sobre la inscripción del alumno logueado (no recibe ids por la URL).
 */
class FamilyMemberController extends Controller
{
    public function show(Request $peticion, FamilySlot $slot, InscriptionService $inscripciones, FamiliaService $familia): FamilyMemberResource
    {
        Gate::authorize('cargarFamiliar', [Inscription::class, $slot]);

        $inscripcion = $inscripciones->currentFor($peticion->user());

        // En Transporte, `?relationship=madre|padre` trae a esa persona (la que ya cargó Estudio, si hay) o el formulario vacío.
        $vinculo = $slot === FamilySlot::Progenitor
            ? HouseholdRelationship::tryFrom((string) $peticion->query('relationship'))
            : null;

        if ($vinculo !== null && in_array($vinculo, $slot->vinculosPosibles(), true)) {
            return new FamilyMemberResource($familia->delVinculo($inscripcion, $vinculo) ?? new HouseholdMember(['relationship' => $vinculo]));
        }

        return new FamilyMemberResource($familia->obtener($inscripcion, $slot) ?? new HouseholdMember);
    }

    public function update(FamilyMemberRequest $peticion, FamilySlot $slot, InscriptionService $inscripciones, FamiliaService $familia): FamilyMemberResource
    {
        $inscripcion = $inscripciones->currentFor($peticion->user());

        return new FamilyMemberResource($familia->guardar($inscripcion, $slot, $peticion->validated()));
    }
}
