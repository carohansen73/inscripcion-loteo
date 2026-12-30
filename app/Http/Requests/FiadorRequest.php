<?php

namespace App\Http\Requests;

use App\Enums\EstadoCivil;
use App\Models\Ingreso;
use App\Models\Persona;
use App\Rules\Cuil;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Controles del paso "Fiador": sus datos, su domicilio y sus ingresos. */
class FiadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->persona !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => preg_replace('/[\s.]/', '', (string) $this->input('dni')),
            'cuil' => preg_replace('/\D/', '', (string) $this->input('cuil')),
            'ingresos' => Ingreso::normalizarLista($this->input('ingresos')),
        ]);
    }

    public function rules(): array
    {
        // Cumple los mismos requisitos de edad que quien se inscribe.
        $nacidoHasta = today()->subYears(config('loteo.edad_minima'))->toDateString();
        $nacidoDespuesDe = today()->subYears(config('loteo.edad_maxima') + 1)->toDateString();

        // No puede ser quien se inscribe ni alguien de su grupo familiar.
        $persona = $this->user()->persona;
        $delGrupo = $persona->inscripciones()->latest('id')->first()?->integrantes()->with('persona')->get()->pluck('persona.dni') ?? collect();

        return [
            'dni' => ['required', 'regex:/^\d{7,8}$/', Rule::notIn($delGrupo->push($persona->dni)->all())],
            'cuil' => ['required', new Cuil((string) $this->input('dni'), 'el DNI')],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$nacidoHasta, 'after:'.$nacidoDespuesDe],
            'nacionalidad' => ['required', 'string', 'max:100'],
            'estado_civil' => ['required', Rule::enum(EstadoCivil::class)],
            'telefono' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'calle' => ['required', 'string', 'max:150'],
            'numero' => ['required', 'string', 'max:20'],
            'piso' => ['nullable', 'string', 'max:10'],
            'departamento' => ['nullable', 'string', 'max:10'],
            'localidad' => ['required', 'string', 'max:100'],
        ] + Ingreso::reglas('ingresos');
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $inscripcionId = $this->user()->persona->inscripciones()->latest('id')->value('id');

                if (Persona::fechaNoCoincide($this->input('dni'), $this->input('fecha_nacimiento'), $inscripcionId)) {
                    $validator->errors()->add('fecha_nacimiento', 'No pudimos validar los datos de esta persona. Revisalos o consultá en la oficina.');
                }
            },
        ];
    }

    public function messages(): array
    {
        $edades = 'El fiador tiene que tener entre '.config('loteo.edad_minima').' y '.config('loteo.edad_maxima').' años.';

        return [
            'dni.regex' => 'El DNI debe tener 7 u 8 números.',
            'dni.not_in' => 'El fiador no puede ser vos ni alguien de tu grupo familiar.',
            'fecha_nacimiento.before_or_equal' => $edades,
            'fecha_nacimiento.after' => $edades,
            'ingresos.required' => 'Cargá al menos un ingreso del fiador.',
        ];
    }

    public function attributes(): array
    {
        return [
            'dni' => 'DNI',
            'cuil' => 'CUIL',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'estado_civil' => 'estado civil',
            'telefono' => 'teléfono',
            'numero' => 'número',
            'ingresos.*.tipo' => 'tipo de ingreso',
            'ingresos.*.monto_mensual' => 'ingreso mensual',
            'ingresos.*.antiguedad_meses' => 'antigüedad',
        ];
    }
}
