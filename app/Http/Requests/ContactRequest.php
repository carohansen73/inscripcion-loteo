<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Sin saltos de línea: el nombre va al asunto del mail (evita inyección de encabezados).
            'nombre' => ['required', 'string', 'max:150', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'email', 'max:200'],
            'telefono' => ['required', 'regex:/^[0-9+\s()-]{6,30}$/'],
            'mensaje' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribí tu nombre y apellido.',
            'telefono.required' => 'Dejanos un teléfono (WhatsApp) para contactarte.',
            'telefono.regex' => 'El teléfono solo puede tener números, espacios, + y -.',
            'mensaje.required' => 'Por favor escribí tu consulta.',
        ];
    }

    /**
     * Si falla la validación, vuelve a la sección de contacto y no al principio de la página.
     */
    protected function getRedirectUrl(): string
    {
        return url()->previous().'#contacto';
    }
}
