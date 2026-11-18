<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * El DNI nuevo, cuando se corrige uno mal escrito: desde el perfil (la propia persona) y desde la pantalla Personas
 * (la administración). Las reglas de cada camino (cuándo se puede, si ya existe) están en `CambioDeDniService`.
 */
class ChangeDniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El DNI se guarda solo con dígitos: "30.111.222" y "30111222" son lo mismo.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['dni' => preg_replace('/[\s.]/', '', (string) $this->input('dni'))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dni' => ['required', 'regex:/^\d{7,8}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.required' => 'Escribí el DNI.',
            'dni.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
        ];
    }
}
