<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectDocumentRequest;
use App\Models\Document;
use App\Models\Inscription;
use App\Services\RevisionDocumentosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Aprobar o rechazar un documento desde el detalle de una inscripción. La ruta exige el permiso
 * `revisar_documentos`; acá se controla además que la inscripción esté enviada, que el documento
 * se pueda ver y que sea de esa inscripción.
 */
class DocumentReviewController extends Controller
{
    public function approve(Request $request, Inscription $inscription, Document $document, RevisionDocumentosService $revision): RedirectResponse
    {
        $this->autorizar($inscription, $document, $revision);

        $revision->aprobar($inscription, $document, $request->user());

        return $this->volver($inscription, 'Documento aprobado.');
    }

    public function reject(RejectDocumentRequest $request, Inscription $inscription, Document $document, RevisionDocumentosService $revision): RedirectResponse
    {
        $this->autorizar($inscription, $document, $revision);

        $revision->rechazar($inscription, $document, $request->user(), $request->validated('reason'));

        return $this->volver($inscription, 'Documento rechazado.');
    }

    private function autorizar(Inscription $inscription, Document $document, RevisionDocumentosService $revision): void
    {
        Gate::authorize('verComoAdministrador', $inscription);
        Gate::authorize('revisar', $document);

        abort_unless($revision->esDeLaInscripcion($inscription, $document), 404);
    }

    private function volver(Inscription $inscription, string $mensaje): RedirectResponse
    {
        return redirect()->to(route('admin.inscripciones.ver', $inscription).'#documentos')->with('status', $mensaje);
    }
}
