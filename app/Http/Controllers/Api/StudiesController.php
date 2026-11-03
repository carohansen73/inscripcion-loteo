<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\StudiesRequest;
use App\Http\Resources\StudiesResource;
use App\Models\Inscription;
use App\Services\EstudiosService;
use App\Services\InscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * API del paso "Estudios": GET devuelve los datos para precargar, PUT los guarda.
 * Siempre trabaja sobre la inscripción del alumno logueado (no recibe ids por la URL).
 */
class StudiesController extends Controller
{
    public function show(Request $peticion, InscriptionService $inscripciones): StudiesResource
    {
        Gate::authorize('fill', Inscription::class);

        return new StudiesResource($inscripciones->currentFor($peticion->user()));
    }

    public function update(StudiesRequest $peticion, InscriptionService $inscripciones, EstudiosService $estudios): StudiesResource
    {
        $inscripcion = $inscripciones->currentFor($peticion->user());

        return new StudiesResource($estudios->guardar($inscripcion, $peticion->validated()));
    }
}
