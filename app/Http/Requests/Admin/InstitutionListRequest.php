<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los filtros del listado de instituciones (llegan en la URL: ?buscar=...&estado=activas). El acceso lo controla el
 * permiso de la ruta, por eso `authorize` deja pasar.
 */
class InstitutionListRequest extends FormRequest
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
            'estado' => ['nullable', Rule::in(['activas', 'inactivas'])],
        ];
    }

    /**
     * Los filtros ya validados, sin los vacíos.
     *
     * @return array{buscar?: string, estado?: string}
     */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
