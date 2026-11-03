<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\ExtraRequest;
use App\Http\Resources\ExtraResource;
use App\Models\Inscription;
use App\Services\ExtraService;
use App\Services\InscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * API del paso "Extra" (Estudio): GET devuelve los datos para precargar, PUT los guarda.
 * Siempre trabaja sobre la inscripción del alumno logueado (no recibe ids por la URL).
 */
class ExtraController extends Controller
{
    public function show(Request $peticion, InscriptionService $inscripciones): ExtraResource
    {
        Gate::authorize('cargarExtra', Inscription::class);

        return new ExtraResource($inscripciones->currentFor($peticion->user()));
    }

    public function update(ExtraRequest $peticion, InscriptionService $inscripciones, ExtraService $extra): ExtraResource
    {
        $inscripcion = $inscripciones->currentFor($peticion->user());

        return new ExtraResource($extra->guardar($inscripcion, $peticion->validated()));
    }
}
