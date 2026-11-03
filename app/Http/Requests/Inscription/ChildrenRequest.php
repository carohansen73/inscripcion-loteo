<?php

namespace App\Http\Requests\Inscription;

use App\Models\Inscription;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de la lista de hijos. Acá se cambia qué datos se piden de cada hijo y cómo se validan.
 *
 * Llega así:  { "hijos": [ { "dni": "...", "nombre": "...", "apellido": "...", "fecha_nacimiento": "2015-03-20" } ] }
 * La lista puede venir vacía (el alumno no tiene hijos o los quitó a todos). No hay máximo.
 */
class ChildrenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cargarHijos', Inscription::class);
    }

    /**
     * El DNI se guarda solo con números: "30.111.222" y "30111222" son el mismo.
     */
    protected function prepareForValidation(): void
    {
        $hijos = $this->input('hijos');

        if (! is_array($hijos)) {
            return;
        }

        foreach ($hijos as $posicion => $hijo) {
            if (is_array($hijo) && isset($hijo['dni'])) {
                $hijos[$posicion]['dni'] = preg_replace('/\D/', '', (string) $hijo['dni']);
            }
        }

        $this->merge(['hijos' => $hijos]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $dniDelAlumno = $this->user()->person->document_number;

        return [
            'hijos' => ['present', 'array'],
            'hijos.*.dni' => ['required', 'regex:/^\d{7,8}$/', 'distinct', Rule::notIn([$dniDelAlumno])],
            'hijos.*.nombre' => ['required', 'string', 'max:100'],
            'hijos.*.apellido' => ['required', 'string', 'max:100'],
            'hijos.*.fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'hijos.*.dni' => 'DNI',
            'hijos.*.nombre' => 'nombre',
            'hijos.*.apellido' => 'apellido',
            'hijos.*.fecha_nacimiento' => 'fecha de nacimiento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hijos.*.dni.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
            'hijos.*.dni.distinct' => 'Este DNI está repetido en la lista.',
            'hijos.*.dni.not_in' => 'Ese es tu propio DNI.',
            'hijos.*.fecha_nacimiento.before' => 'La fecha de nacimiento tiene que ser anterior a hoy.',
        ];
    }
}
