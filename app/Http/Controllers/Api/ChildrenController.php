<?php

namespace App\Http\Controllers\Api;

use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\ChildrenRequest;
use App\Http\Resources\ChildResource;
use App\Models\Inscription;
use App\Services\DocumentosService;
use App\Services\HijosService;
use App\Services\InscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * API de los hijos del alumno:
 *  - GET /api/inscription/children  → los hijos ya cargados, cada uno con los documentos que se le piden
 *  - PUT /api/inscription/children  → deja guardada la lista completa que se envía (responde igual que el GET)
 *
 * Siempre trabaja sobre la inscripción del alumno logueado (no recibe ids por la URL).
 */
class ChildrenController extends Controller
{
    public function show(Request $peticion, InscriptionService $inscripciones, HijosService $hijos, DocumentosService $documentos): AnonymousResourceCollection
    {
        Gate::authorize('cargarHijos', Inscription::class);

        return $this->respuesta($inscripciones->currentFor($peticion->user()), $hijos, $documentos);
    }

    public function update(ChildrenRequest $peticion, InscriptionService $inscripciones, HijosService $hijos, DocumentosService $documentos): AnonymousResourceCollection
    {
        $inscripcion = $inscripciones->currentFor($peticion->user());

        $hijos->guardar($inscripcion, array_values($peticion->validated('hijos')));

        return $this->respuesta($inscripcion, $hijos, $documentos);
    }

    /** Los hijos cargados, cada uno con sus documentos pedidos (y el archivo, si ya se subió). */
    private function respuesta(Inscription $inscripcion, HijosService $hijos, DocumentosService $documentos): AnonymousResourceCollection
    {
        $pedidos = $documentos->pedidos($inscripcion, FormStep::Identidad)
            ->filter(fn ($pedido) => $pedido->sujeto === DocumentSubject::Hijo);

        $lista = $hijos->listar($inscripcion);

        $lista->each(fn ($hijo) => $hijo->setRelation(
            'pedidos',
            $pedidos->filter(fn ($pedido) => $pedido->persona?->id === $hijo->person_id)->values(),
        ));

        return ChildResource::collection($lista);
    }
}
