<?php

namespace App\Http\Resources;

use App\Enums\DocumentStatus;
use App\Support\PedidoDeDocumento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo sale un documento pedido (una fila del checklist) en la API. Es el único lugar que define su JSON.
 *
 * @mixin PedidoDeDocumento
 */
class DocumentRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->clave,
            'type_id' => $this->tipo->id,
            'step' => $this->paso->value,
            'subject' => $this->sujeto->value,
            'name' => $this->tipo->name,
            'person' => $this->persona?->full_name,
            'required' => $this->obligatorio,
            'enabled' => $this->habilitado,
            'help' => $this->ayuda,
            'formats' => strtoupper(str_replace(',jpeg', '', $this->tipo->allowed_formats)),
            'document' => $this->documento ? [
                'id' => $this->documento->id,
                'original_name' => $this->documento->original_name,
                'size_kb' => $this->documento->size_kb,
                'status' => $this->documento->status->value,
                'rejection_reason' => $this->documento->status === DocumentStatus::Rechazado ? $this->documento->rejection_reason : null,
                'url' => route('documentos.mostrar', $this->documento),
            ] : null,
        ];
    }
}
