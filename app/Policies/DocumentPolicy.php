<?php

namespace App\Policies;

use App\Enums\UserPermission;
use App\Models\Document;
use App\Models\User;
use App\Services\DocumentosService;

class DocumentPolicy
{
    public function __construct(private readonly DocumentosService $documentos) {}

    /**
     * ¿Puede un administrador aprobar o rechazar este documento? Hace falta el permiso de revisar
     * documentos Y poder ver el documento (inscripción ya enviada, ver `DocumentosService::puedeVerComoAdministrador`).
     */
    public function revisar(User $usuario, Document $documento): bool
    {
        return $usuario->can(UserPermission::RevisarDocumentos->value)
            && $this->documentos->puedeVerComoAdministrador($usuario, $documento);
    }
}
