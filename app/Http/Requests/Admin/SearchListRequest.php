<?php

namespace App\Http\Requests\Admin;

use App\Enums\ScholarshipType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los filtros de los listados simples del panel (borradores y no inscriptos): un buscador y, en borradores,
 * la beca. Llegan en la URL (?buscar=...&beca=study). El acceso lo controla el permiso de cada ruta.
 */
class SearchListRequest extends FormRequest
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
            'beca' => ['nullable', Rule::in(array_map(fn (ScholarshipType $tipo) => $tipo->value, ScholarshipType::cases()))],
        ];
    }

    /**
     * Los filtros ya validados, sin los vacíos.
     *
     * @return array{buscar?: string, beca?: string}
     */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
