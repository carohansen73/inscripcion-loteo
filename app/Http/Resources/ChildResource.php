<?php

namespace App\Http\Resources;

use App\Models\HouseholdMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo sale cada hijo en la API. Para agregar o quitar un dato de la respuesta se toca acá.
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
            'dni' => $persona->document_number,
            'nombre' => $persona->first_name,
            'apellido' => $persona->last_name,
            'fecha_nacimiento' => $persona->birth_date?->format('Y-m-d'),
        ];
    }
}
