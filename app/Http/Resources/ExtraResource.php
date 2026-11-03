<?php

namespace App\Http\Resources;

use App\Models\Inscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo sale el paso "Extra" en la API. Es el único lugar que define la forma del JSON.
 *
 * `has_vehicle` sale como 1, 0 o null (todavía sin responder) porque el formulario lo muestra en un desplegable.
 *
 * @mixin Inscription
 */
class ExtraResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'housing' => $this->housing,
            'has_vehicle' => $this->has_vehicle === null ? null : (int) $this->has_vehicle,
            'occupation' => $this->occupation,
            'declared_income' => $this->declared_income,
        ];
    }
}
