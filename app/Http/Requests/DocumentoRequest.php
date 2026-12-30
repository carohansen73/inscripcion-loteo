<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Controles de una subida. El formato y el peso según el tipo los revisa ArchivoSeguroService. */
class DocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->persona !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['dni' => preg_replace('/[\s.]/', '', (string) $this->input('dni'))]);
    }

    public function rules(): array
    {
        $permitidos = config('loteo.documentos.por_persona');
        $de = is_string($this->input('de')) ? $this->input('de') : '';

        return [
            'de' => ['required', Rule::in(array_keys($permitidos))],
            'dni' => ['required_if:de,integrante', 'nullable', 'regex:/^\d{7,8}$/'],
            'tipo' => ['required', Rule::in(array_keys($permitidos[$de] ?? []))],
            'archivo' => ['required', 'file', 'max:'.max((int) config('loteo.documentos.foto_max_kb'), 5120)],
        ];
    }

    public function messages(): array
    {
        return [
            'archivo.uploaded' => 'No pudimos recibir el archivo. Puede que pese demasiado.',
            'archivo.max' => 'El archivo pesa demasiado.',
            'tipo.in' => 'Ese documento no corresponde.',
        ];
    }
}
