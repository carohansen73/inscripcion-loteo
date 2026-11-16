<?php

namespace App\Http\Requests\Admin;

use App\Enums\ScholarshipType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Qué beca se mira en el listado de requisitos (llega en la URL: ?beca=transport; sin nada, Estudio). El acceso lo
 * controla el permiso de la ruta, por eso `authorize` deja pasar.
 */
class RequirementListRequest extends FormRequest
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
            'beca' => ['nullable', Rule::enum(ScholarshipType::class)],
        ];
    }

    public function beca(): ScholarshipType
    {
        return ScholarshipType::tryFrom((string) $this->validated('beca')) ?? ScholarshipType::Estudio;
    }
}
