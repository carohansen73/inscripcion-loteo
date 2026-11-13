<?php

namespace App\Policies;

use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Models\InscriptionScholarship;
use App\Models\User;

class InscriptionScholarshipPolicy
{
    /**
     * El alumno solo se da de baja de sus propias becas y mientras no haya una decisión final.
     */
    public function withdraw(User $user, InscriptionScholarship $requested): bool
    {
        return $requested->inscription->applicant->user_id === $user->id
            && $requested->status->canWithdraw();
    }

    /**
     * ¿Puede un administrador habilitar este borrador para que el alumno lo complete y lo envíe (pasa a
     * "incompleta")? Hace falta el permiso de habilitar borradores y que la beca siga en borrador. Quien nunca
     * empezó no tiene borrador, así que no hay nada que habilitar.
     */
    public function habilitar(User $usuario, InscriptionScholarship $becaPedida): bool
    {
        return $usuario->can(UserPermission::HabilitarBorradores->value)
            && $becaPedida->status === ScholarshipStatus::Borrador;
    }

    /**
     * ¿Puede un administrador decidir esta beca (aprobar, pedir correcciones o rechazar)? Hace falta el
     * permiso de decidir becas y que la beca ya esté enviada (los borradores y las retiradas no se deciden).
     */
    public function decidir(User $usuario, InscriptionScholarship $becaPedida): bool
    {
        return $usuario->can(UserPermission::DecidirBecas->value)
            && in_array($becaPedida->status, ScholarshipStatus::enviadas(), true);
    }
}
