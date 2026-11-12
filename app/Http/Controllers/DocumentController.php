<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\DocumentosService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga de un documento. Los archivos están en un disco privado: solo se sirven por acá, a su
 * dueño y a los administradores con permiso de ver inscripciones (solo las ya enviadas).
 * Las reglas están en `DocumentosService::puedeVer` y `puedeVerComoAdministrador`.
 */
class DocumentController extends Controller
{
    public function show(Request $peticion, Document $document, DocumentosService $documentos): StreamedResponse
    {
        $usuario = $peticion->user();

        abort_unless(
            $documentos->puedeVer($usuario, $document) || $documentos->puedeVerComoAdministrador($usuario, $document),
            404,
        );

        return Storage::disk($document->disk)->response($document->path, $document->original_name, [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
