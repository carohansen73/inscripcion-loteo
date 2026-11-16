<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los filtros del listado de usuarios (llegan en la URL: ?buscar=...&rol=admin). El acceso lo controla el permiso de
 * la ruta, por eso `authorize` deja pasar.
 */
class UserListRequest extends FormRequest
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
            'buscar' => ['nullable', 'string', 'max:100'],
            'rol' => ['nullable', Rule::in(array_map(fn (UserRole $rol) => $rol->value, UserRole::cases()))],
        ];
    }

    /**
     * Los filtros ya validados, sin los vacíos.
     *
     * @return array{buscar?: string, rol?: string}
     */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
