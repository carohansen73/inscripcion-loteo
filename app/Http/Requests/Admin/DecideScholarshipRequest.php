<?php

namespace App\Http\Requests\Admin;

use App\Enums\ScholarshipStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * La decisión sobre una beca: qué se decide (aprobar, pedir correcciones o rechazar), la observación que lee
 * el alumno (obligatoria si pide correcciones o rechaza) y la nota interna (opcional). El permiso y que la beca
 * esté enviada se controlan en el controller, con la policy.
 */
class DecideScholarshipRequest extends FormRequest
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
        $pidenObservacion = array_map(
            fn (ScholarshipStatus $estado) => $estado->value,
            array_filter(ScholarshipStatus::decisiones(), fn (ScholarshipStatus $estado) => $estado->pideObservacion()),
        );

        return [
            'decision' => ['required', Rule::in(array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::decisiones()))],
            'observation' => ['nullable', 'string', 'max:1000', Rule::requiredIf(in_array($this->input('decision'), $pidenObservacion, true))],
            'internal_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => 'decisión',
            'observation' => 'observación para el alumno',
            'internal_note' => 'nota interna',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'observation.required' => 'Escribí la observación para el alumno: qué tiene que corregir o por qué no se aprobó.',
        ];
    }

    public function decision(): ScholarshipStatus
    {
        return ScholarshipStatus::from($this->validated('decision'));
    }
}
