<?php

namespace App\Http\Controllers;

use App\Enums\UserPermission;
use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Única salida de los archivos subidos. Los ve quien se inscribió o la oficina con permiso.
 * A cualquier otro se le responde 404, para no confirmar que el archivo existe.
 */
class DocumentoDescargaController extends Controller
{
    public function __invoke(Request $request, int $documento): Response
    {
        $documento = Documento::with('inscripcion.solicitante', 'tipo')->findOrFail($documento);
        $usuario = $request->user();

        abort_unless(
            $documento->inscripcion->solicitante->usuario_id === $usuario->id
                || $usuario->can(UserPermission::VerInscripciones->value),
            404,
        );

        abort_unless(Storage::disk($documento->disco)->exists($documento->ruta), 404);

        // Las fotos (re-codificadas por nosotros) se ven en el navegador; los PDF se descargan.
        return Storage::disk($documento->disco)->response(
            $documento->ruta,
            $documento->tipo->codigo.'-'.$documento->id.'.'.pathinfo($documento->ruta, PATHINFO_EXTENSION),
            [
                'Content-Type' => $documento->mime,
                'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
                'Cache-Control' => 'private, no-store',
            ],
            $documento->mime === 'application/pdf' ? 'attachment' : 'inline',
        );
    }
}
