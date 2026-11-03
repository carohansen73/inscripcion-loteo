<?php

namespace App\Services;

use App\Models\Person;

/**
 * Paso "Identidad" del formulario: guarda los datos fijos del alumno en `people`.
 */
class IdentityStepService
{
    /**
     * @param  array<string, mixed>  $data  Ya validado por IdentityRequest
     */
    public function save(Person $person, array $data): Person
    {
        $person->update($data);

        return $person->refresh();
    }
}
