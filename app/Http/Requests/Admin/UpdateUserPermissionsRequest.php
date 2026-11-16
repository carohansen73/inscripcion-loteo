<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los permisos sueltos que se le dan a un administrador (los tildados en la pantalla de permisos). El acceso lo
 * controla el permiso de la ruta (`gestionar_usuarios`); las reglas de quién puede darlos, `GestionDeUsuariosService`.
 * Si no se tilda ninguno, el campo no llega: se interpreta como "ninguno".
 */
class UpdateUserPermissionsRequest extends FormRequest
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
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['string', Rule::in(array_map(fn (UserPermission $permiso) => $permiso->value, UserPermission::asignables()))],
        ];
    }

    /**
     * @return list<string>
     */
    public function permisos(): array
    {
        return array_values($this->validated('permisos') ?? []);
    }
}
