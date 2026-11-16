<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserRegistrationService;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los datos para registrar un administrador desde el panel del superadmin. El acceso lo controla el permiso de la
 * ruta (`gestionar_usuarios`), por eso `authorize` deja pasar; si ya existe una cuenta con ese email o ese DNI, se
 * le dice que le cambie el rol desde el listado.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El DNI se guarda solo con dígitos ("30.111.222" y "30111222" son la misma persona) y el email en minúsculas.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => preg_replace('/[\s.]/', '', (string) $this->input('dni')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            // Repetido solo si ya tiene cuenta: una persona cargada por otro (sin usuario) se vincula.
            'dni' => [
                'required',
                'regex:/^\d{7,8}$/',
                Rule::unique('people', 'document_number')
                    ->where(fn (Builder $consulta) => $consulta
                        ->where('document_type', UserRegistrationService::DOCUMENT_TYPE)
                        ->whereNotNull('user_id')),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'rol' => ['required', Rule::in([UserRole::Admin->value, UserRole::Superadmin->value])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Ese email ya tiene una cuenta. Buscalo en el listado y cambiale el rol.',
            'dni.unique' => 'Ese DNI ya pertenece a una cuenta. Buscalo en el listado y cambiale el rol.',
            'dni.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
        ];
    }

    public function rol(): UserRole
    {
        return UserRole::from($this->validated('rol'));
    }
}
