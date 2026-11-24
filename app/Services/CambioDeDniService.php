<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Exceptions\PersonChangeNotAllowedException;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cambio del DNI de una persona (la corrección de un error de tipeo). Hay dos caminos:
 *
 *  1. La propia persona, desde su perfil, MIENTRAS no haya enviado ninguna inscripción (ni figure como familiar en una
 *     ya enviada): hasta entonces nadie revisó sus documentos contra ese número. Si el DNI ya está cargado a nombre de
 *     otra persona, el mensaje es genérico (no se revela qué DNI existen).
 *  2. La administración, desde Personas (permiso `gestionar_personas`), en cualquier momento y también para quien tiene
 *     cuenta: se supone que confirmó el DNI con la persona. Ahí sí se avisa si el número ya lo tiene otra persona.
 *
 * El CUIL lleva el DNI adentro (`20-12345678-6`), así que acompaña al DNI: cuando lo corrige la administración, escribe
 * también el CUIL nuevo (el formulario valida que coincida con el DNI nuevo); cuando lo corrige la propia persona, el CUIL
 * se borra y lo vuelve a cargar ella en "Tus datos" (se valida contra el DNI nuevo). Los vínculos con los familiares
 * son por id, así que no se tocan.
 * Cada cambio queda en la auditoría (quién y por qué camino; nunca los números).
 *
 * El DNI de una cuenta de administración (administrador o superadmin) solo lo corrige un superadmin.
 *
 * Dónde tocar: cuándo puede cambiarlo la persona, en `puedeCambiarElPropio`; qué mensaje ve, en `rechazarPorRepetido`.
 */
class CambioDeDniService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Si la persona todavía puede cambiar su DNI sola: no tiene inscripciones enviadas (como alumno ni como familiar).
     */
    public function puedeCambiarElPropio(User $usuario): bool
    {
        $persona = $usuario->person;

        if ($persona === null) {
            return false;
        }

        $comoAlumno = $persona->inscriptions()->withTrashed()->whereNotNull('submitted_at')->exists();

        $comoFamiliar = $persona->householdMemberships()
            ->whereHas('inscription', fn ($inscripcion) => $inscripcion->withTrashed()->whereNotNull('submitted_at'))
            ->exists();

        return ! $comoAlumno && ! $comoFamiliar;
    }

    /**
     * La persona cambia su propio DNI desde el perfil.
     *
     * @throws PersonChangeNotAllowedException
     */
    public function cambiarElPropio(User $usuario, string $dni): void
    {
        if (! $this->puedeCambiarElPropio($usuario)) {
            throw new PersonChangeNotAllowedException('Ya enviaste una inscripción, así que no podés cambiar tu DNI vos. Escribinos a '.config('becas.mails.contacto').' y lo corregimos.');
        }

        $persona = $usuario->person;

        if ($persona->document_number === $dni) {
            throw new PersonChangeNotAllowedException('Ese ya es tu DNI.');
        }

        if ($this->otraConEseDni($persona, $dni) !== null) {
            $this->rechazarPorRepetido();
        }

        $this->aplicar($usuario, $persona, $dni, 'la propia persona');
    }

    /**
     * ¿Puede esta persona de la administración corregir el DNI de esa otra? Siempre, salvo que la otra tenga una cuenta de
     * administración: esas solo las cambia un superadmin.
     */
    public function puedeCorregirPorAdministracion(User $actor, Person $persona): bool
    {
        return $persona->user?->rolDeAdministracion() === null || $actor->hasRole(UserRole::Superadmin->value);
    }

    /**
     * La administración corrige el DNI de cualquier persona (con o sin cuenta), junto con su CUIL (ya validado contra el
     * DNI nuevo; null si la persona no tenía CUIL cargado).
     *
     * @throws PersonChangeNotAllowedException
     */
    public function corregirPorAdministracion(User $actor, Person $persona, string $dni, ?string $cuil): void
    {
        if (! $this->puedeCorregirPorAdministracion($actor, $persona)) {
            throw new PersonChangeNotAllowedException('El DNI de una cuenta de administración lo cambia solo el superadmin.');
        }

        if ($persona->document_number === $dni) {
            return;
        }

        $otra = $this->otraConEseDni($persona, $dni);

        if ($otra !== null) {
            throw new PersonChangeNotAllowedException("Ya hay otra persona cargada con ese DNI (n.º {$otra->id}). Buscala en Personas: si es la misma, hay que unificarlas antes de cambiar el DNI.");
        }

        $this->aplicar($actor, $persona, $dni, 'la administración', $cuil);
    }

    /** Otra persona (incluso dada de baja) que ya tiene ese DNI: el número es único. */
    private function otraConEseDni(Person $persona, string $dni): ?Person
    {
        return Person::withTrashed()
            ->where('document_type', $persona->document_type)
            ->where('document_number', $dni)
            ->where('id', '!=', $persona->id)
            ->first();
    }

    /**
     * Mensaje genérico: no dice si el DNI ya existe en el sistema.
     *
     * @throws PersonChangeNotAllowedException
     */
    private function rechazarPorRepetido(): never
    {
        throw new PersonChangeNotAllowedException('No pudimos usar ese DNI. Revisá que esté bien escrito o escribinos a '.config('becas.mails.contacto').'.');
    }

    /**
     * @param  string|null  $cuilNuevo  el CUIL que escribió la administración; null borra el que había
     */
    private function aplicar(User $actor, Person $persona, string $dni, string $porQuien, ?string $cuilNuevo = null): void
    {
        DB::transaction(function () use ($actor, $persona, $dni, $porQuien, $cuilNuevo) {
            $teniaCuil = $persona->cuil !== null;

            $persona->update(['document_number' => $dni, 'cuil' => $cuilNuevo]);

            $this->auditoria->registrar(AuditEvent::DniCambiado, $actor, $persona, [
                'por' => $porQuien,
                'cuil' => $cuilNuevo !== null ? 'cambiado' : ($teniaCuil ? 'borrado' : 'sin_cuil'),
            ]);
        });
    }
}
