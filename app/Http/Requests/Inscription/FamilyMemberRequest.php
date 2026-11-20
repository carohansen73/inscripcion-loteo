<?php

namespace App\Http\Requests\Inscription;

use App\Enums\AbsenceReason;
use App\Enums\FamilySlot;
use App\Enums\HouseholdRelationship;
use App\Enums\Sex;
use App\Models\Inscription;
use App\Rules\Cuil;
use App\Services\FamiliaService;
use App\Services\InscriptionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de madre (tutora) o padre (o tutor). Los campos y sus reglas están todos acá.
 *
 * Si la beca permite la ausencia (Estudio) y el alumno marca `is_absent`, solo se pide el motivo (un alumno menor
 * no puede marcar ausentes a la madre y al padre a la vez: ver `after()`).
 * Ocupación e ingresos se piden solo si la beca los exige (Estudio).
 */
class FamilyMemberRequest extends FormRequest
{
    private ?Inscription $inscripcion = null;

    public function authorize(): bool
    {
        return $this->user()->can('cargarFamiliar', [Inscription::class, $this->route('slot')]);
    }

    /**
     * DNI, CUIL y teléfono se guardan solo con números. Los ingresos aceptan coma: "150000,50".
     */
    protected function prepareForValidation(): void
    {
        foreach (['document_number', 'cuil', 'phone'] as $campo) {
            if ($this->filled($campo)) {
                $this->merge([$campo => preg_replace('/\D/', '', (string) $this->input($campo))]);
            }
        }

        if ($this->filled('declared_income')) {
            $this->merge(['declared_income' => str_replace(',', '.', (string) $this->input('declared_income'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tipo = app(InscriptionService::class)->tipoQueRige($this->inscripcion());

        if ($tipo?->allowsMissingParent() && $this->boolean('is_absent')) {
            return [
                'is_absent' => ['required', 'boolean'],
                'absence_reason' => ['required', Rule::enum(AbsenceReason::class)],
            ];
        }

        $reglas = [];

        // En Transporte el alumno dice quién es esa persona: su madre (o tutora) o su padre (o tutor), salvo la que
        // se declaró ausente en Estudio (esa no se puede elegir).
        if ($this->route('slot') === FamilySlot::Progenitor) {
            $reglas['relationship'] = ['required', Rule::enum(HouseholdRelationship::class)->only(
                app(FamiliaService::class)->vinculosElegibles($this->inscripcion()),
            )];
        }

        $reglas += [
            'document_number' => ['required', 'regex:/^\d{7,8}$/', Rule::notIn($this->dnisYaCargados())],
            'cuil' => ['required', new Cuil($this->input('document_number'))],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'sex' => ['required', Rule::enum(Sex::class)],
            'street' => ['required', 'string', 'max:150'],
            'street_number' => ['required', 'string', 'max:20'],
            'floor' => ['nullable', 'string', 'max:10'],
            'apartment' => ['nullable', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'digits_between:8,15'],
            'email' => ['nullable', 'email', 'max:255'],
        ];

        if ($tipo?->asksParentIncome()) {
            $reglas['occupation'] = ['required', 'string', 'max:255'];
            $reglas['declared_income'] = ['required', 'numeric', 'min:0', 'max:999999999'];
        }

        return $reglas;
    }

    /**
     * Un alumno menor de edad no puede dejar a la madre y al padre ausentes a la vez: tiene que figurar alguien
     * (madre, padre o tutor) que responda por él. El error se muestra en el motivo, que es lo que se ve en esa pantalla.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || ! $this->boolean('is_absent')) {
                    return;
                }

                if ($this->inscripcion()->applicant->isMinor() && $this->elOtroYaEstaAusente()) {
                    $validator->errors()->add('absence_reason', 'Siendo menor de edad, tiene que figurar al menos tu madre o tu padre (o una tutora o un tutor). Cargá los datos de uno de los dos.');
                }
            },
        ];
    }

    /**
     * ¿La otra persona (el padre si se carga la madre, y al revés) ya está marcada como ausente en esta inscripción?
     */
    private function elOtroYaEstaAusente(): bool
    {
        $otro = match ($this->route('slot')) {
            FamilySlot::Madre => HouseholdRelationship::Padre,
            FamilySlot::Padre => HouseholdRelationship::Madre,
            default => null,
        };

        return $otro !== null && $this->inscripcion()->householdMembers()
            ->where('relationship', $otro)
            ->where('is_absent', true)
            ->exists();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'relationship' => 'persona a cargar',
            'is_absent' => 'ausencia',
            'absence_reason' => 'motivo',
            'document_number' => 'DNI',
            'cuil' => 'CUIL',
            'first_name' => 'nombre',
            'last_name' => 'apellido',
            'birth_date' => 'fecha de nacimiento',
            'sex' => 'sexo',
            'street' => 'calle',
            'street_number' => 'número',
            'floor' => 'piso',
            'apartment' => 'departamento',
            'city' => 'ciudad',
            'postal_code' => 'código postal',
            'phone' => 'teléfono',
            'email' => 'email',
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
            'relationship.required' => 'Elegí a quién vas a cargar: a tu madre (o tutora) o a tu padre (o tutor).',
            'relationship.enum' => 'Esa opción no se puede elegir. Elegí a tu madre (o tutora) o a tu padre (o tutor) que figuran como presentes.',
            'document_number.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
            'document_number.not_in' => 'Ese DNI ya está cargado en tu inscripción (es el tuyo o el de otro familiar).',
            'phone.digits_between' => 'El teléfono debe tener entre 8 y 15 números, con el código de área y sin 0 ni 15.',
            'birth_date.before' => 'La fecha de nacimiento tiene que ser anterior a hoy.',
            'declared_income.numeric' => 'Escribí los ingresos solo con números. Si no tiene, poné 0.',
        ];
    }

    /**
     * DNI del alumno y de los demás familiares de la inscripción (no se puede repetir una persona).
     *
     * @return list<string>
     */
    private function dnisYaCargados(): array
    {
        /** @var FamilySlot $casillero */
        $casillero = $this->route('slot');

        // El casillero de Transporte es la madre o el padre, según lo que elija: la otra persona sí cuenta como "otro".
        $propios = $casillero->vinculoFijo() !== null
            ? $casillero->vinculosPosibles()
            : array_filter($casillero->vinculosPosibles(), fn ($vinculo) => $vinculo->value === $this->input('relationship'));

        $deLosOtros = $this->inscripcion()->householdMembers()
            ->whereNotIn('relationship', $propios)
            ->whereNotNull('person_id')
            ->with('person')
            ->get()
            ->map(fn ($miembro) => $miembro->person->document_number)
            ->all();

        return [$this->user()->person->document_number, ...$deLosOtros];
    }

    private function inscripcion(): Inscription
    {
        return $this->inscripcion ??= app(InscriptionService::class)->currentFor($this->user());
    }
}
