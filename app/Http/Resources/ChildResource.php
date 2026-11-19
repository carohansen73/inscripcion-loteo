<?php

namespace App\Http\Resources;

use App\Models\HouseholdMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo sale cada hijo en la API. Para agregar o quitar un dato de la respuesta se toca acá.
 *
 * `id` es el de la persona (la pantalla lo usa para subir los documentos del hijo) y `documentos` son los que se le
 * piden y, si ya se subieron, el archivo (el controller los deja en la relación `pedidos`).
 *
 * @mixin HouseholdMember
 */
class ChildResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $persona = $this->person;

        return [
            'id' => $persona->id,
            'dni' => $persona->document_number,
            'nombre' => $persona->first_name,
            'apellido' => $persona->last_name,
            'fecha_nacimiento' => $persona->birth_date?->format('Y-m-d'),
            'documentos' => DocumentRequestResource::collection($this->relationLoaded('pedidos') ? $this->getRelation('pedidos') : []),
        ];
    }
}
