<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\UserRegistrationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El DNI se guarda solo con dígitos: "30.111.222" y "30111222" son la misma persona.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => preg_replace('/[\s.]/', '', (string) $this->input('dni')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Repetido solo si ya tiene cuenta: una persona declarada por otro (sin usuario) puede registrarse.
            'dni' => [
                'required',
                'regex:/^\d{7,8}$/',
                Rule::unique('people', 'document_number')
                    ->where(fn (Builder $query) => $query
                        ->where('document_type', UserRegistrationService::DOCUMENT_TYPE)
                        ->whereNotNull('user_id')),
            ],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
        ];
    }
}
