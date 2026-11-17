<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Lo que se escribe en el buscador de personas (llega en la URL: ?buscar=30111222). Hacen falta al menos 3 caracteres:
 * es un buscador, no un listado de todos. El acceso lo controla el permiso de la ruta (`gestionar_personas`).
 */
class PersonSearchRequest extends FormRequest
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
            'buscar' => ['nullable', 'string', 'min:3', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'buscar.min' => 'Escribí al menos 3 caracteres (un DNI o parte de un nombre).',
        ];
    }

    /**
     * Lo que se buscó, o null si no escribió nada.
     */
    public function texto(): ?string
    {
        $texto = trim((string) $this->validated('buscar'));

        // El DNI se busca igual con o sin puntos.
        return $texto === '' ? null : (preg_match('/^[\d.\s]+$/', $texto) ? preg_replace('/[\s.]/', '', $texto) : $texto);
    }
}
