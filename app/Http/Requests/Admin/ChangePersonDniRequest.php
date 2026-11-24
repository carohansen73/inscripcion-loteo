<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ChangeDniRequest;
use App\Models\Person;
use App\Rules\Cuil;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El DNI nuevo y el CUIL nuevo de una persona, cuando la administración corrige un DNI mal escrito. El CUIL lleva el DNI
 * adentro, así que se pide junto con él y tiene que coincidir con el DNI nuevo. Es obligatorio si la persona ya tenía un
 * CUIL cargado; si no tenía, es opcional (se puede dejar vacío).
 */
class ChangePersonDniRequest extends ChangeDniRequest
{
    /**
     * El CUIL se guarda solo con dígitos: "20-30111223-6" y "20301112236" son lo mismo.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->filled('cuil')) {
            $this->merge(['cuil' => preg_replace('/\D/', '', (string) $this->input('cuil'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $teniaCuil = $this->route('person') instanceof Person && $this->route('person')->cuil !== null;

        return parent::rules() + [
            'cuil' => [$teniaCuil ? 'required' : 'nullable', new Cuil($this->input('dni'), 'el DNI nuevo')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'cuil.required' => 'Escribí también el CUIL: lleva el DNI adentro y hay que corregirlo junto con él.',
        ];
    }
}
