<?php

namespace App\Http\Requests\Inscription;

use App\Models\Inscription;
use App\Models\Institution;
use App\Services\InscriptionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del paso "Estudios". Los campos y sus reglas están todos acá.
 *
 * Carrera e institución se piden siempre. El año que cursa y la ciudad solo si rige Estudio
 * (ver `ScholarshipType::pideAnioYCiudad`); en Transporte se ignoran aunque lleguen.
 */
class StudiesRequest extends FormRequest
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
        $reglas = [
            'career' => ['required', 'string', 'max:255'],
            // Un id de institución activa del listado, o "otra" (y entonces hay que escribir el nombre).
            'institution_id' => ['required', Rule::in([
                ...Institution::where('is_active', true)->pluck('id')->map(fn ($id) => (string) $id)->all(),
                Institution::OTRA,
            ])],
            'institution_other' => ['required_if:institution_id,'.Institution::OTRA, 'nullable', 'string', 'max:255'],
        ];

        if ($this->pideAnioYCiudad()) {
            $reglas['career_year'] = ['required', 'string', 'max:30'];
            $reglas['establishment_city'] = ['required', 'string', 'max:255'];
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'career' => 'carrera',
            'career_year' => 'año que cursás',
            'institution_id' => 'institución',
            'institution_other' => 'nombre de la institución',
            'establishment_city' => 'ciudad',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'institution_id.in' => 'Elegí una institución del listado o "Otra".',
            'institution_other.required_if' => 'Escribí el nombre de la institución.',
        ];
    }

    private function pideAnioYCiudad(): bool
    {
        $inscripciones = app(InscriptionService::class);

        $inscripcion = $inscripciones->currentFor($this->user());

        return $inscripcion !== null && $inscripciones->tipoQueRige($inscripcion)?->pideAnioYCiudad() === true;
    }
}
