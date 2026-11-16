<?php

namespace App\Http\Requests\Admin;

use App\Models\Call;
use App\Services\GestionDeConvocatoriasService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los datos para crear o editar una convocatoria. Sirve para las dos pantallas: al editar (`{call}` en la ruta) el año
 * no se pide ni se cambia. El acceso lo controla el permiso de la ruta (`gestionar_convocatorias`), por eso `authorize`
 * deja pasar. Las fechas llegan de campos "datetime-local" (`2026-12-01T00:00`).
 */
class SaveCallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Si la convocatoria ya existe (se está editando), la devuelve; si es una nueva, null.
     */
    private function convocatoria(): ?Call
    {
        $convocatoria = $this->route('call');

        return $convocatoria instanceof Call ? $convocatoria : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'name' => ['required', 'string', 'max:100'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            // El seguimiento es de mitad de año: tiene que abrir después de que cierra la inscripción. Va completo o no va.
            'follow_up_opens_at' => ['nullable', 'date', 'required_with:follow_up_closes_at', 'after_or_equal:closes_at'],
            'follow_up_closes_at' => ['nullable', 'date', 'required_with:follow_up_opens_at', 'after:follow_up_opens_at'],
        ];

        if ($this->convocatoria() === null) {
            $reglas['year'] = ['required', 'integer', 'between:2020,2100', Rule::unique(Call::class, 'year')];
        }

        return $reglas;
    }

    /**
     * Dos convocatorias no pueden pisarse: los alumnos ven una sola. Se revisa solo si lo demás está bien.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $otra = app(GestionDeConvocatoriasService::class)->convocatoriaQueSePisa(
                    $this->input('opens_at'),
                    $this->input('closes_at'),
                    $this->convocatoria(),
                );

                if ($otra !== null) {
                    $validator->errors()->add('opens_at', "Esas fechas se pisan con la convocatoria «{$otra->name}» (del {$otra->opens_at->format('d/m/Y')} al {$otra->closes_at->format('d/m/Y')}). Los alumnos ven una sola a la vez.");
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'year' => 'año',
            'name' => 'nombre',
            'opens_at' => 'apertura',
            'closes_at' => 'cierre',
            'follow_up_opens_at' => 'apertura del seguimiento',
            'follow_up_closes_at' => 'cierre del seguimiento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.unique' => 'Ya hay una convocatoria de ese año: editala en lugar de crear otra.',
            'closes_at.after' => 'El cierre tiene que ser posterior a la apertura.',
            'follow_up_opens_at.after_or_equal' => 'El seguimiento tiene que abrir después de que cierra la inscripción.',
            'follow_up_opens_at.required_with' => 'Si cargás el cierre del seguimiento, falta la apertura.',
            'follow_up_closes_at.required_with' => 'Si cargás la apertura del seguimiento, falta el cierre.',
            'follow_up_closes_at.after' => 'El cierre del seguimiento tiene que ser posterior a su apertura.',
        ];
    }
}
