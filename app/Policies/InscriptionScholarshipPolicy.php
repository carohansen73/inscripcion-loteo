<?php

namespace App\Policies;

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
}
