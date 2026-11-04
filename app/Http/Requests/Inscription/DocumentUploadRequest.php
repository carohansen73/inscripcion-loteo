<?php

namespace App\Http\Requests\Inscription;

use App\Models\Inscription;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación de la subida de un documento. El formato real y el tamaño por tipo los controla
 * ArchivoSeguroService; acá solo se corta lo que es evidentemente demasiado grande.
 */
class DocumentUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fill', Inscription::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:60'],
            'archivo' => ['required', 'file', 'max:'.config('becas.documentos.foto_max_kb')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Elegí un archivo.',
            'archivo.file' => 'No pudimos recibir el archivo. Probá de nuevo.',
            'archivo.max' => 'El archivo pesa demasiado.',
        ];
    }
}
