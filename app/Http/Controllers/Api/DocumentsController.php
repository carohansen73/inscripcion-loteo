<?php

namespace App\Http\Controllers\Api;

use App\Enums\FormStep;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\DocumentUploadRequest;
use App\Http\Resources\DocumentRequestResource;
use App\Models\Document;
use App\Models\Inscription;
use App\Services\DocumentosService;
use App\Services\InscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * API de los documentos de la inscripción. Cada archivo se envía solo, aparte del "Guardar" del paso.
 *
 * GET    /api/inscription/documents?step=identidad  → qué documentos se piden (en ese paso) y cuáles ya están
 * POST   /api/inscription/documents                 → sube uno (campos: key, archivo)
 * DELETE /api/inscription/documents/{document}      → saca uno
 */
class DocumentsController extends Controller
{
    public function index(Request $peticion, InscriptionService $inscripciones, DocumentosService $documentos): AnonymousResourceCollection
    {
        Gate::authorize('fill', Inscription::class);

        $datos = $peticion->validate(['step' => ['nullable', Rule::enum(FormStep::class)]]);

        $paso = isset($datos['step']) ? FormStep::from($datos['step']) : null;

        return DocumentRequestResource::collection(
            $documentos->pedidos($inscripciones->currentFor($peticion->user()), $paso),
        );
    }

    public function store(DocumentUploadRequest $peticion, InscriptionService $inscripciones, DocumentosService $documentos): JsonResponse
    {
        $inscripcion = $inscripciones->currentFor($peticion->user());

        $pedido = $documentos->buscar($inscripcion, $peticion->validated('key'))
            ?? throw ValidationException::withMessages(['key' => 'Ese documento no se pide en tu inscripción.']);

        $documentos->subir($inscripcion, $peticion->user(), $pedido, $peticion->file('archivo'));

        return (new DocumentRequestResource($documentos->buscar($inscripcion, $pedido->clave)))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Request $peticion, Document $document, InscriptionService $inscripciones, DocumentosService $documentos): JsonResponse
    {
        Gate::authorize('fill', Inscription::class);

        abort_unless($documentos->quitar($inscripciones->currentFor($peticion->user()), $document), 404);

        return response()->json(null, 204);
    }
}
