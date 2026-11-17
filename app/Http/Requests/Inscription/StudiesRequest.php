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
 * (ver `ScholarshipType::pideAnioYCiudad`); el valor del pasaje solo si pidió Transporte
 * (`ScholarshipType::pideValorDelPasaje`). Lo que no corresponde se ignora aunque llegue.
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
        $inscripciones = app(InscriptionService::class);
        $inscripcion = $inscripciones->currentFor($this->user());

        $reglas = [
            'career' => ['required', 'string', 'max:255'],
            // Un id de institución del listado (activa, o la que ya tenía elegida aunque se haya desactivado), o "otra" (y entonces hay que escribir el nombre).
            'institution_id' => ['required', Rule::in([
                ...Institution::disponibles($inscripcion?->institution_id)->pluck('id')->map(fn ($id) => (string) $id)->all(),
                Institution::OTRA,
            ])],
            'institution_other' => ['required_if:institution_id,'.Institution::OTRA, 'nullable', 'string', 'max:255'],
        ];

        if ($inscripciones->tipoQueRige($inscripcion)?->pideAnioYCiudad()) {
            $reglas['career_year'] = ['required', 'string', 'max:30'];
            $reglas['establishment_city'] = ['required', 'string', 'max:255'];
        }

        // El pasaje es de Transporte: se pide aunque rija Estudio si también pidió Transporte.
        if ($inscripciones->pideValorDelPasaje($inscripcion)) {
            $reglas['ticket_price'] = ['required', 'numeric', 'min:0', 'max:99999999'];
        }

        return $reglas;
    }

    /**
     * El valor del pasaje acepta coma: "1500,50".
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('ticket_price')) {
            $this->merge(['ticket_price' => str_replace(',', '.', (string) $this->input('ticket_price'))]);
        }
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
            'ticket_price' => 'valor del pasaje por viaje',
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
            'ticket_price.numeric' => 'Escribí el valor del pasaje por viaje solo con números.',
        ];
    }
}
