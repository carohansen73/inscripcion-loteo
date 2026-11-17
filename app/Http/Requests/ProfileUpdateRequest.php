<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $cambiaElEmail = mb_strtolower(trim((string) $this->input('email'))) !== mb_strtolower($this->user()->email);

        return [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // El email es lo que recupera la cuenta: para cambiarlo hay que escribir la clave actual (si no, con una
            // sesión abierta en una compu ajena alcanzaría para quedarse con la cuenta).
            'current_password' => $cambiaElEmail ? ['required', 'current_password'] : ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Para cambiar tu email escribí tu clave actual.',
            'current_password.current_password' => 'La clave actual no es correcta.',
        ];
    }
}
