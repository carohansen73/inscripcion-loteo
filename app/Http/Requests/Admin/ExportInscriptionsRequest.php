<?php

namespace App\Http\Requests\Admin;

use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los filtros de la exportación de inscripciones (llegan en la URL: ?beca=...&estado=...&cuenta=...). El acceso lo
 * controla el permiso de la ruta, por eso `authorize` deja pasar.
 */
class ExportInscriptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Una beca o "ambas" (las que pidieron Estudio y Transporte).
            'beca' => ['nullable', Rule::in([...array_map(fn (ScholarshipType $tipo) => $tipo->value, ScholarshipType::cases()), 'ambas'])],
            'estado' => ['nullable', Rule::in(array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas()))],
            'cuenta' => ['nullable', Rule::in(['con', 'sin'])],
        ];
    }

    /**
     * Los filtros ya validados, sin los vacíos.
     *
     * @return array{beca?: string, estado?: string, cuenta?: string}
     */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
