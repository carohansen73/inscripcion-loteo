<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Con qué institución se unifica la repetida. El acceso lo controla el permiso de la ruta (`gestionar_instituciones`);
 * las reglas (no consigo misma, la elegida activa), `GestionDeInstitucionesService::unificar`.
 */
class MergeInstitutionRequest extends FormRequest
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
            'destino_id' => ['required', 'integer', 'exists:institutions,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['destino_id' => 'institución a la que se unifica'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['destino_id.required' => 'Elegí con qué institución se unifica.'];
    }
}
