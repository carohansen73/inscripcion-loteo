<?php

namespace App\Policies;

use App\Enums\FamilySlot;
use App\Enums\UserPermission;
use App\Models\Inscription;
use App\Models\User;
use App\Services\CuentaDeCobroService;
use App\Services\FamiliaService;
use App\Services\InscriptionService;

class InscriptionPolicy
{
    public function __construct(
        private readonly InscriptionService $inscriptions,
        private readonly FamiliaService $familia,
        private readonly CuentaDeCobroService $cuentas,
    ) {}

    /**
     * ¿Puede un administrador ver esta inscripción? Tiene que tener el permiso de ver inscripciones y la
     * inscripción tiene que estar enviada: los borradores son del alumno y no se muestran (ver `Inscription::scopeEnviada`).
     */
    public function verComoAdministrador(User $usuario, Inscription $inscripcion): bool
    {
        return $usuario->can(UserPermission::VerInscripciones->value)
            && Inscription::enviada()->whereKey($inscripcion->id)->exists();
    }

    /**
     * ¿Puede un administrador ver el CBU completo y la imagen de la cuenta de cobro de esta inscripción, y verificarla
     * o rechazarla? Hace falta el permiso `ver_cuentas`, poder ver la inscripción (ya enviada) y que el alumno ya
     * haya cargado la cuenta.
     */
    public function verCuenta(User $usuario, Inscription $inscripcion): bool
    {
        return $usuario->can(UserPermission::VerCuentas->value)
            && $inscripcion->payment_account_id !== null
            && $this->verComoAdministrador($usuario, $inscripcion);
    }

    /**
     * ¿Puede un administrador cargar la cuenta de cobro en nombre del alumno? Hace falta el permiso `cargar_cuentas`,
     * poder ver la inscripción (ya enviada) y que tenga alguna beca aprobada, igual que para el alumno.
     */
    public function cargarCuentaDelAlumno(User $usuario, Inscription $inscripcion): bool
    {
        return $usuario->can(UserPermission::CargarCuentas->value)
            && $this->verComoAdministrador($usuario, $inscripcion)
            && $this->cuentas->puedeCargar($inscripcion);
    }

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
     * ¿Puede completar ese casillero de familiar (madre, padre, o el de Transporte)? Tiene que poder completar
     * el formulario Y la beca que rige tiene que pedir ese casillero (ver `ScholarshipType::casillerosAPedir`).
     */
    public function cargarFamiliar(User $user, FamilySlot $casillero): bool
    {
        if (! $this->fill($user)) {
            return false;
        }

        $inscripcion = $this->inscriptions->currentFor($user);

        return in_array($casillero, $this->familia->casillerosAPedir($inscripcion), true);
    }

    /**
     * ¿Puede cargar o cambiar su cuenta de cobro? Su inscripción de la convocatoria vigente tiene que tener
     * alguna beca aprobada (ver `CuentaDeCobroService::puedeCargar`). No depende de las fechas: la cuenta se
     * carga cuando ya se aprobó, que puede ser con la convocatoria cerrada.
     */
    public function cargarCuenta(User $user): bool
    {
        $inscripcion = $this->inscriptions->currentFor($user);

        return $inscripcion !== null && $this->cuentas->puedeCargar($inscripcion);
    }

    /**
     * ¿Puede cargar el paso "Extra" (vivienda, vehículo, ocupación e ingresos)? Tiene que poder
     * completar el formulario Y la beca que rige tiene que pedirlo (hoy, Estudio).
     */
    public function cargarExtra(User $user): bool
    {
        if (! $this->fill($user)) {
            return false;
        }

        $inscripcion = $this->inscriptions->currentFor($user);

        return $this->inscriptions->tipoQueRige($inscripcion)?->pideDatosExtra() === true;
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
