<?php

namespace App\Http\Requests\Admin;

use App\Models\Institution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los datos para agregar o editar una institución (la misma para las dos pantallas: al editar va `{institution}` en la
 * ruta). El acceso lo controla el permiso de la ruta (`gestionar_instituciones`), por eso `authorize` deja pasar.
 *
 * El nombre es único sin distinguir mayúsculas ni tildes (lo resuelve la base) y se guarda con los espacios arreglados,
 * igual que cuando un alumno escribe una con "Otra".
 */
class SaveInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) preg_replace('/\s+/', ' ', (string) $this->input('name'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $actual = $this->route('institution');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Institution::class, 'name')->ignore($actual instanceof Institution ? $actual->id : null)],
            // Sin orden, va al final.
            'sort' => ['nullable', 'integer', 'between:0,65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre', 'sort' => 'orden'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => 'Ya hay una institución con ese nombre (no se distinguen mayúsculas ni tildes). Si es la misma, unificalas desde el listado.'];
    }
}
