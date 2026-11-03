<?php

namespace App\Policies;

use App\Models\User;
use App\Services\InscriptionService;

class InscriptionPolicy
{
    public function __construct(private readonly InscriptionService $inscriptions) {}

    /**
     * El alumno puede completar el formulario si su inscripción de la convocatoria vigente tiene
     * alguna beca editable (ver `ScholarshipStatus::canEdit`). No recibe una inscripción por
     * parámetro: siempre es la propia, así que no hay un id ajeno que pedir.
     */
    public function fill(User $user): bool
    {
        $inscription = $this->inscriptions->currentFor($user);

        if ($inscription === null) {
            return false;
        }

        $callIsOpen = $inscription->call->isOpen();

        return $inscription->scholarships->contains(fn ($requested) => $requested->status->canEdit($callIsOpen));
    }

    /**
     * ¿Puede cargar sus hijos? Tiene que poder completar el formulario Y haber pedido una beca
     * que los pida (hoy, Estudio: ver `ScholarshipType::pideHijos`).
     */
    public function cargarHijos(User $user): bool
    {
        if (! $this->fill($user)) {
            return false;
        }

        $inscripcion = $this->inscriptions->currentFor($user);

        foreach ($inscripcion->scholarships as $becaPedida) {
            if ($becaPedida->status->isRequested() && $becaPedida->scholarship->type()->pideHijos()) {
                return true;
            }
        }

        return false;
    }
}
