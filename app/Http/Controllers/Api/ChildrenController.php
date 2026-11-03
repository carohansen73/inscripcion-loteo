<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\ChildrenRequest;
use App\Http\Resources\ChildResource;
use App\Models\Inscription;
use App\Services\HijosService;
use App\Services\InscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * API de los hijos del alumno:
 *  - GET /api/inscription/children  → los hijos ya cargados
 *  - PUT /api/inscription/children  → deja guardada la lista completa que se envía
 *
 * Siempre trabaja sobre la inscripción del alumno logueado (no recibe ids por la URL).
 */
class ChildrenController extends Controller
{
    public function show(Request $peticion, InscriptionService $inscripciones, HijosService $hijos): AnonymousResourceCollection
    {
        Gate::authorize('cargarHijos', Inscription::class);

        $inscripcion = $inscripciones->currentFor($peticion->user());

        return ChildResource::collection($hijos->listar($inscripcion));
    }

    public function update(ChildrenRequest $peticion, InscriptionService $inscripciones, HijosService $hijos): AnonymousResourceCollection
    {
        $inscripcion = $inscripciones->currentFor($peticion->user());

        $hijos->guardar($inscripcion, array_values($peticion->validated('hijos')));

        return ChildResource::collection($hijos->listar($inscripcion));
    }
}
