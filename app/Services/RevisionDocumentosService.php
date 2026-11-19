<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\InscriptionEventType;
use App\Models\Document;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\User;
use App\Support\PedidoDeDocumento;
use Illuminate\Support\Facades\DB;

/**
 * La revisión de documentos por parte de un administrador: aprobar o rechazar con motivo.
 *
 * Cada revisión guarda quién y cuándo (`reviewed_by`, `reviewed_at`), el motivo si se rechaza, y deja un
 * evento en el historial de la inscripción. Se puede cambiar de opinión: un documento aprobado o rechazado
 * se puede volver a revisar. Un documento aprobado el alumno ya no lo puede reemplazar ni sacar
 * (ver `DocumentosService::subir`); si hay que cambiarlo, el administrador lo rechaza primero.
 *
 * Esto no cambia el estado de la beca: pedirle correcciones al alumno ("Incompleta") es otra acción (sprint 7).
 *
 * Dónde tocar: el texto que queda en el historial, en `registrar()`; quién puede revisar, en `DocumentPolicy`.
 */
class RevisionDocumentosService
{
    public function __construct(private readonly DocumentosService $documentos) {}

    /**
     * ¿Este documento es el vigente de algún pedido de esa inscripción? Evita revisar, desde una inscripción,
     * un archivo que no le corresponde.
     */
    public function esDeLaInscripcion(Inscription $inscripcion, Document $documento): bool
    {
        return $this->documentos->pedidos($inscripcion, todasLasPedidas: true)
            ->contains(fn (PedidoDeDocumento $pedido) => $pedido->documento?->id === $documento->id);
    }

    public function aprobar(Inscription $inscripcion, Document $documento, User $revisor): void
    {
        $this->revisar($inscripcion, $documento, $revisor, DocumentStatus::Aprobado, null);
    }

    public function rechazar(Inscription $inscripcion, Document $documento, User $revisor, string $motivo): void
    {
        $this->revisar($inscripcion, $documento, $revisor, DocumentStatus::Rechazado, trim($motivo));
    }

    private function revisar(Inscription $inscripcion, Document $documento, User $revisor, DocumentStatus $estado, ?string $motivo): void
    {
        DB::transaction(function () use ($inscripcion, $documento, $revisor, $estado, $motivo) {
            $anterior = $documento->status;

            $documento->forceFill([
                'status' => $estado,
                'reviewed_by' => $revisor->id,
                'reviewed_at' => now(),
                'rejection_reason' => $motivo,
            ])->save();

            $this->registrar($inscripcion, $documento, $revisor, $anterior, $estado, $motivo);
        });
    }

    /**
     * Deja el evento en el historial. No es visible para el alumno: lo que él ve de un rechazo es el motivo
     * del documento, no quién lo revisó.
     */
    private function registrar(Inscription $inscripcion, Document $documento, User $revisor, DocumentStatus $anterior, DocumentStatus $nuevo, ?string $motivo): void
    {
        $detalle = $documento->documentType->name.' de '.($documento->person->full_name ?? 'una persona sin nombre cargado');

        InscriptionEvent::create([
            'inscription_id' => $inscripcion->id,
            'type' => InscriptionEventType::DocumentoRevisado,
            'from_value' => $anterior->value,
            'to_value' => $nuevo->value,
            'message' => $motivo === null ? $detalle : "{$detalle}: {$motivo}",
            'visible_to_applicant' => false,
            'actor_id' => $revisor->id,
        ]);
    }
}
