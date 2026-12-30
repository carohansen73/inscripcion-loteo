<?php

namespace App\Http\Requests;

use App\Enums\EstadoCivil;
use App\Rules\Cuil;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Controles del paso "Tus datos". */
class DatosRequest extends FormRequest
{
    /** El CUIL se guarda solo con números: "20-30111222-3" pasa a "20301112223". */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'cuil' => preg_replace('/\D/', '', (string) $this->input('cuil')),
        ]);
    }

    public function rules(): array
    {
        // Para tener entre 18 y 65 años hay que haber nacido entre estas dos fechas.
        $nacidoHasta = today()->subYears(config('loteo.edad_minima'))->toDateString();
        $nacidoDespuesDe = today()->subYears(config('loteo.edad_maxima') + 1)->toDateString();

        return [
            'cuil' => ['required', new Cuil($this->user()->persona->dni)],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$nacidoHasta, 'after:'.$nacidoDespuesDe],
            'nacionalidad' => ['required', 'string', 'max:100'],
            'estado_civil' => ['required', Rule::enum(EstadoCivil::class)],
            'telefono' => ['required', 'string', 'max:20'],
            'calle' => ['required', 'string', 'max:150'],
            'numero' => ['required', 'string', 'max:20'],
            'piso' => ['nullable', 'string', 'max:10'],
            'departamento' => ['nullable', 'string', 'max:10'],
            'localidad' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        $edades = 'Para inscribirte tenés que tener entre '.config('loteo.edad_minima').' y '.config('loteo.edad_maxima').' años.';

        return [
            'fecha_nacimiento.before_or_equal' => $edades,
            'fecha_nacimiento.after' => $edades,
        ];
    }

    public function attributes(): array
    {
        return [
            'cuil' => 'CUIL',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'estado_civil' => 'estado civil',
            'telefono' => 'teléfono',
            'numero' => 'número',
        ];
    }
}
