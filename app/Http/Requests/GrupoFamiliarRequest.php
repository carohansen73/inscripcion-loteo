<?php

namespace App\Http\Requests;

use App\Enums\EstadoCivil;
use App\Enums\Vinculo;
use App\Models\Ingreso;
use App\Models\Persona;
use App\Rules\Cuil;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Controles del paso "Grupo familiar". Llega la lista completa: { integrantes: [ {...}, {...} ] }. */
class GrupoFamiliarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->persona !== null;
    }

    /** Deja DNI, CUIL y montos como se guardan: "30.111.222" pasa a "30111222" y "350.000,50" a "350000.50". */
    protected function prepareForValidation(): void
    {
        $integrantes = collect($this->input('integrantes'))->map(function ($integrante) {
            if (! is_array($integrante)) {
                return $integrante;
            }

            return array_merge($integrante, [
                'dni' => preg_replace('/[\s.]/', '', (string) ($integrante['dni'] ?? '')),
                'cuil' => preg_replace('/\D/', '', (string) ($integrante['cuil'] ?? '')),
                'ingresos' => Ingreso::normalizarLista($integrante['ingresos'] ?? []),
            ]);
        })->values()->all();

        $this->merge(['integrantes' => $integrantes]);
    }

    public function rules(): array
    {
        $obligatorio = config('loteo.grupo_familiar_obligatorio');

        $reglas = [
            'integrantes' => [$obligatorio ? 'required' : 'present', 'array', 'max:20'],
            'integrantes.*.vinculo' => ['required', Rule::enum(Vinculo::class)],
            'integrantes.*.dni' => ['required', 'regex:/^\d{7,8}$/', 'distinct', Rule::notIn([$this->user()->persona->dni]), Rule::notIn(array_filter([$this->dniDelFiador()]))],
            'integrantes.*.nombre' => ['required', 'string', 'max:100'],
            'integrantes.*.apellido' => ['required', 'string', 'max:100'],
            'integrantes.*.fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'integrantes.*.nacionalidad' => ['required', 'string', 'max:100'],
            'integrantes.*.email' => ['nullable', 'email', 'max:255'],
            'integrantes.*.aporta_ingresos' => ['required', 'boolean'],
        ];

        // Estas reglas dependen de lo que se cargó en cada integrante.
        foreach ($this->input('integrantes') as $i => $integrante) {
            $mayor = $this->esMayor($integrante['fecha_nacimiento'] ?? null);
            $aporta = (bool) ($integrante['aporta_ingresos'] ?? false);

            $reglas["integrantes.$i.cuil"] = ['required', new Cuil($integrante['dni'] ?? '', 'el DNI')];
            // A los menores no se les exige estado civil ni teléfono.
            $reglas["integrantes.$i.estado_civil"] = [$mayor ? 'required' : 'nullable', Rule::enum(EstadoCivil::class)];
            $reglas["integrantes.$i.telefono"] = [$mayor ? 'required' : 'nullable', 'string', 'max:20'];

            if ($aporta) {
                $reglas += Ingreso::reglas("integrantes.$i.ingresos");
            }
        }

        return $reglas;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $integrantes = $this->input('integrantes');

                if (collect($integrantes)->where('vinculo', Vinculo::Pareja->value)->count() > 1) {
                    $validator->errors()->add('integrantes', 'Solo podés cargar una pareja.');
                }

                // Si la persona ya está cargada por su cuenta o en otra inscripción, la fecha tiene que coincidir.
                $persona = $this->user()->persona;
                $inscripcionId = $persona->inscripciones()->latest('id')->value('id');

                foreach ($integrantes as $i => $integrante) {
                    if (Persona::fechaNoCoincide($integrante['dni'], $integrante['fecha_nacimiento'], $inscripcionId)) {
                        $validator->errors()->add("integrantes.$i.fecha_nacimiento", 'No pudimos validar los datos de esta persona. Revisalos o consultá en la oficina.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'integrantes.required' => 'Tenés que cargar al menos un integrante.',
            'integrantes.*.ingresos.required' => 'Si tiene ingresos, cargá al menos uno.',
            'integrantes.*.dni.regex' => 'El DNI debe tener 7 u 8 números.',
            'integrantes.*.dni.distinct' => 'Este DNI está repetido.',
            'integrantes.*.dni.not_in' => 'No podés cargar tu DNI ni el de tu fiador.',
        ];
    }

    public function attributes(): array
    {
        return [
            'integrantes.*.vinculo' => 'vínculo',
            'integrantes.*.fecha_nacimiento' => 'fecha de nacimiento',
            'integrantes.*.estado_civil' => 'estado civil',
            'integrantes.*.telefono' => 'teléfono',
            'integrantes.*.ingresos.*.tipo' => 'tipo de ingreso',
            'integrantes.*.ingresos.*.monto_mensual' => 'ingreso mensual',
            'integrantes.*.ingresos.*.antiguedad_meses' => 'antigüedad',
        ];
    }

    /** El fiador no puede estar además en el grupo familiar. */
    private function dniDelFiador(): ?string
    {
        return $this->user()->persona->inscripciones()->latest('id')->first()?->garante?->dni;
    }

    private function esMayor(?string $fecha): bool
    {
        return $fecha !== null
            && strtotime($fecha) !== false
            && now()->parse($fecha)->age >= config('loteo.mayoria_de_edad');
    }
}
