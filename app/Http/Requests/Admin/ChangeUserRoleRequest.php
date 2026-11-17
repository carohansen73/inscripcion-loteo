<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * El rol nuevo de un usuario (alumno, administrador o superadmin). El acceso lo controla el permiso de la ruta
 * (`gestionar_usuarios`); las reglas de quién puede cambiar a quién, `GestionDeUsuariosService`.
 */
class ChangeUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rol' => ['required', Rule::in(array_map(fn (UserRole $rol) => $rol->value, UserRole::cases()))],
            // Solo se piden si la persona todavía no tiene nombre y apellido y el rol es de administración (ver el servicio).
            'nombre' => ['nullable', 'string', 'max:100'],
            'apellido' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function rol(): UserRole
    {
        return UserRole::from($this->validated('rol'));
    }
}
