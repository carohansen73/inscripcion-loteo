<?php

namespace App\Http\Requests\Inscription;

use App\Enums\AbsenceReason;
use App\Enums\HouseholdRelationship;
use App\Enums\Sex;
use App\Models\Inscription;
use App\Rules\Cuil;
use App\Services\FamiliaService;
use App\Services\InscriptionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de madre, padre o responsable. Los campos y sus reglas están todos acá.
 *
 * Si la beca permite la ausencia (Estudio) y el alumno marca `is_absent`, solo se pide el motivo.
 * Ocupación e ingresos se piden solo si la beca los exige (Estudio).
 */
class FamilyMemberRequest extends FormRequest
{
    private ?Inscription $inscripcion = null;

    public function authorize(): bool
    {
        return $this->user()->can('cargarFamiliar', [Inscription::class, $this->route('relationship')]);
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

        // En Transporte el alumno dice quién es esa persona: su madre, su padre u otro responsable.
        if ($this->route('relationship') === HouseholdRelationship::Responsable) {
            $reglas['relationship'] = ['required', Rule::enum(HouseholdRelationship::class)->only(FamiliaService::VINCULOS_DE_UN_RESPONSABLE)];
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
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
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
        /** @var HouseholdRelationship $casillero */
        $casillero = $this->route('relationship');

        // El casillero del responsable puede ser la madre o el padre: ninguno de los tres cuenta como "otro".
        $propios = $casillero === HouseholdRelationship::Responsable
            ? FamiliaService::VINCULOS_DE_UN_RESPONSABLE
            : [$casillero];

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
