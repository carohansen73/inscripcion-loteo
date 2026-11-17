<?php

namespace App\Http\Resources;

use App\Models\HouseholdMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cómo sale madre o padre (o tutora o tutor) en la API. Es el único lugar que define la forma del JSON.
 * Si todavía no cargó nada, se arma con un HouseholdMember vacío y salen todos los campos vacíos.
 *
 * `is_absent` sale como 0/1 porque el formulario lo muestra en un desplegable.
 *
 * @mixin HouseholdMember
 */
class FamilyMemberResource extends JsonResource
{
    /**
     * Siempre 200: Laravel respondería 201 cuando el familiar se crea recién, pero acá es un PUT.
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->setStatusCode(200);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $persona = $this->person;

        // Una persona con cuenta propia es dueña de sus datos: a quien la carga como familiar no se le muestran los
        // de contacto (domicilio, teléfono, email), que escribió ella. Los de identidad sí (los tuvo que escribir para enlazarla).
        $conCuenta = $persona?->user_id !== null;

        return [
            // Qué es esa persona del alumno (en Transporte lo elige él: madre o padre).
            'relationship' => $this->relationship?->value,

            'is_absent' => (int) $this->is_absent,
            'absence_reason' => $this->absence_reason?->value,

            'document_number' => $persona?->document_number,
            'cuil' => $persona?->cuil,
            'first_name' => $persona?->first_name,
            'last_name' => $persona?->last_name,
            'birth_date' => $persona?->birth_date?->format('Y-m-d'),
            'sex' => $persona?->sex?->value,
            'street' => $conCuenta ? null : $persona?->street,
            'street_number' => $conCuenta ? null : $persona?->street_number,
            'floor' => $conCuenta ? null : $persona?->floor,
            'apartment' => $conCuenta ? null : $persona?->apartment,
            'city' => $conCuenta ? null : $persona?->city,
            'postal_code' => $conCuenta ? null : $persona?->postal_code,
            'phone' => $conCuenta ? null : $persona?->phone,
            'email' => $conCuenta ? null : $persona?->email,

            'occupation' => $this->occupation,
            'declared_income' => $this->declared_income,
        ];
    }
}
