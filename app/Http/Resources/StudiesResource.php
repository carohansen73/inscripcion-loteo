<?php

namespace App\Http\Resources;

use App\Models\Inscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo sale el paso "Estudios" en la API. Es el único lugar que define la forma del JSON:
 * para agregar o quitar un campo de la respuesta se toca acá.
 *
 * @mixin Inscription
 */
class StudiesResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'career' => $this->career,
            'career_year' => $this->career_year,
            'institution_id' => $this->institution_id,
            'establishment_city' => $this->establishment_city,
            'ticket_price' => $this->ticket_price,
        ];
    }
}
