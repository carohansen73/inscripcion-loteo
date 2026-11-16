<?php

namespace App\Http\Requests\Admin;

use App\Enums\DocumentOwner;
use App\Models\DocumentType;
use App\Services\GestionDeTiposDeDocumentoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los datos para agregar o editar un tipo de documento (la misma para las dos pantallas: al editar va `{documentType}`
 * en la ruta). El acceso lo controla el permiso de la ruta (`gestionar_requisitos`). Al editar no se pide ni se cambia si
 * es de la persona o de cada año (`owner`).
 */
class SaveDocumentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) preg_replace('/\s+/', ' ', (string) $this->input('name')))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $actual = $this->route('documentType');
        $reglas = [
            'name' => ['required', 'string', 'max:255', Rule::unique(DocumentType::class, 'name')->ignore($actual instanceof DocumentType ? $actual->id : null)],
            'description' => ['nullable', 'string', 'max:500'],
            'formats' => ['required', 'array', 'min:1'],
            'formats.*' => ['string', Rule::in(array_keys(GestionDeTiposDeDocumentoService::FORMATOS))],
            'max_mb' => ['required', 'integer', 'between:1,'.GestionDeTiposDeDocumentoService::PDF_MAX_MB],
        ];

        if (! $actual instanceof DocumentType) {
            $reglas['owner'] = ['required', Rule::enum(DocumentOwner::class)];
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'formats' => 'formatos',
            'max_mb' => 'tamaño máximo',
            'owner' => 'cuándo se sube',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Ya hay un tipo de documento con ese nombre.',
            'formats.required' => 'Elegí al menos un formato.',
            'formats.min' => 'Elegí al menos un formato.',
        ];
    }
}
