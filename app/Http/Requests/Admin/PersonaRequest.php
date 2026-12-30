<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Datos de un ciudadano corregidos desde su perfil en el panel. */
class PersonaRequest extends FormRequest
{
    use ReglasDePersona;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => $this->soloDigitos($this->input('dni')),
            'cuil' => $this->soloDigitos($this->input('cuil')),
        ]);
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $reglas = $this->reglasDePersona();
        $reglas['dni'][] = Rule::unique('personas', 'dni')->ignore($this->route('persona'));

        return $reglas;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return $this->nombresDePersona();
    }
}
