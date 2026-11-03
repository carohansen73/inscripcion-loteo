<?php

namespace App\Http\Controllers\Api;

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
 * API de madre, padre y responsable:
 *  - GET /api/inscription/family/{madre|padre|responsable}  → lo ya cargado (vacío si no hay nada)
 *  - PUT /api/inscription/family/{madre|padre|responsable}  → lo guarda
 *
 * Siempre trabaja sobre la inscripción del alumno logueado (no recibe ids por la URL).
 */
class FamilyMemberController extends Controller
{
    public function show(Request $peticion, HouseholdRelationship $relationship, InscriptionService $inscripciones, FamiliaService $familia): FamilyMemberResource
    {
        Gate::authorize('cargarFamiliar', [Inscription::class, $relationship]);

        $inscripcion = $inscripciones->currentFor($peticion->user());

        return new FamilyMemberResource($familia->obtener($inscripcion, $relationship) ?? new HouseholdMember);
    }

    public function update(FamilyMemberRequest $peticion, HouseholdRelationship $relationship, InscriptionService $inscripciones, FamiliaService $familia): FamilyMemberResource
    {
        $inscripcion = $inscripciones->currentFor($peticion->user());

        return new FamilyMemberResource($familia->guardar($inscripcion, $relationship, $peticion->validated()));
    }
}
