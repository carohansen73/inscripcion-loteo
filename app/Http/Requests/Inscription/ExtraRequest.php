<?php

namespace App\Http\Requests\Inscription;

use App\Enums\Housing;
use App\Models\Inscription;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del paso "Extra" (Estudio): vivienda, vehículo, ocupación e ingresos del alumno.
 * Los campos y sus reglas están todos acá.
 */
class ExtraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cargarExtra', Inscription::class);
    }

    /**
     * Los ingresos aceptan coma: "150000,50".
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('declared_income')) {
            $this->merge(['declared_income' => str_replace(',', '.', (string) $this->input('declared_income'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'housing' => ['required', Rule::enum(Housing::class)],
            'has_vehicle' => ['required', 'boolean'],
            'occupation' => ['required', 'string', 'max:255'],
            'declared_income' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'housing' => 'vivienda',
            'has_vehicle' => 'vehículo',
            'occupation' => 'ocupación',
            'declared_income' => 'ingresos',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'has_vehicle.required' => 'Indicá si tenés vehículo.',
            'has_vehicle.boolean' => 'Indicá si tenés vehículo.',
            'declared_income.numeric' => 'Escribí los ingresos solo con números. Si no tenés, poné 0.',
        ];
    }
}
