<?php

namespace App\Http\Resources;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo sale el paso "Identidad" en la API. Es el único lugar que define la forma del JSON:
 * para agregar o quitar un campo de la respuesta se toca acá.
 *
 * @mixin Person
 */
class IdentityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Datos que se muestran pero no se editan en este paso.
            'document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'email' => $this->user?->email,

            // Datos que el alumno completa.
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'cuil' => $this->cuil,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'sex' => $this->sex?->value,
            'marital_status' => $this->marital_status?->value,
            'phone' => $this->phone,
            'street' => $this->street,
            'street_number' => $this->street_number,
            'floor' => $this->floor,
            'apartment' => $this->apartment,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
        ];
    }
}
