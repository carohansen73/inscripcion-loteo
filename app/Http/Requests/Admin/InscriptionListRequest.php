<?php

namespace App\Http\Requests\Admin;

use App\Enums\ScholarshipStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los filtros del listado de inscripciones (llegan en la URL: ?buscar=...&estado=...&institucion=...).
 * El acceso lo controla el permiso de la ruta, por eso `authorize` deja pasar.
 */
class InscriptionListRequest extends FormRequest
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
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in(array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas()))],
            'institucion' => ['nullable', 'integer', 'exists:institutions,id'],
        ];
    }

    /**
     * Los filtros ya validados, sin los vacíos.
     *
     * @return array{buscar?: string, estado?: string, institucion?: int}
     */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
