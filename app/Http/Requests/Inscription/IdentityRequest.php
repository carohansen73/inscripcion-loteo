<?php

namespace App\Http\Requests\Inscription;

use App\Enums\MaritalStatus;
use App\Enums\Sex;
use App\Models\Inscription;
use App\Rules\Cuil;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del paso "Identidad". Los campos y sus reglas están todos acá.
 */
class IdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fill', Inscription::class);
    }

    /**
     * CUIL y teléfono se guardan solo con dígitos: "20-12345678-6" y "20123456786" son lo mismo.
     */
    protected function prepareForValidation(): void
    {
        foreach (['cuil', 'phone'] as $field) {
            if ($this->filled($field)) {
                $this->merge([$field => preg_replace('/\D/', '', (string) $this->input($field))]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'cuil' => ['required', new Cuil($this->user()->person->document_number)],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'sex' => ['required', Rule::enum(Sex::class)],
            'marital_status' => ['required', Rule::enum(MaritalStatus::class)],
            'phone' => ['required', 'digits_between:8,15'],
            'street' => ['required', 'string', 'max:150'],
            'street_number' => ['required', 'string', 'max:20'],
            'floor' => ['nullable', 'string', 'max:10'],
            'apartment' => ['nullable', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'nombre',
            'last_name' => 'apellido',
            'cuil' => 'CUIL',
            'birth_date' => 'fecha de nacimiento',
            'sex' => 'sexo',
            'marital_status' => 'estado civil',
            'phone' => 'teléfono',
            'street' => 'calle',
            'street_number' => 'número',
            'floor' => 'piso',
            'apartment' => 'departamento',
            'city' => 'ciudad',
            'postal_code' => 'código postal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.digits_between' => 'El teléfono debe tener entre 8 y 15 números, con el código de área y sin 0 ni 15.',
            'birth_date.before' => 'La fecha de nacimiento tiene que ser anterior a hoy.',
        ];
    }
}
