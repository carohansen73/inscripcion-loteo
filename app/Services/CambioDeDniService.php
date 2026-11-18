<?php

namespace App\Services;

use App\Enums\AuditEvent;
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
 * Al cambiar el DNI se borra el CUIL cargado, porque lleva el DNI adentro (`20-12345678-6`): la persona lo vuelve a
 * cargar y se valida contra el DNI nuevo. Los vínculos con los familiares son por id, así que no se tocan.
 * Cada cambio queda en la auditoría (quién y por qué camino; nunca los números).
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
     * La administración corrige el DNI de cualquier persona (con o sin cuenta).
     *
     * @throws PersonChangeNotAllowedException
     */
    public function corregirPorAdministracion(User $actor, Person $persona, string $dni): void
    {
        if ($persona->document_number === $dni) {
            return;
        }

        $otra = $this->otraConEseDni($persona, $dni);

        if ($otra !== null) {
            throw new PersonChangeNotAllowedException("Ya hay otra persona cargada con ese DNI (n.º {$otra->id}). Buscala en Personas: si es la misma, hay que unificarlas antes de cambiar el DNI.");
        }

        $this->aplicar($actor, $persona, $dni, 'la administración');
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

    private function aplicar(User $actor, Person $persona, string $dni, string $porQuien): void
    {
        DB::transaction(function () use ($actor, $persona, $dni, $porQuien) {
            $teniaCuil = $persona->cuil !== null;

            $persona->update(['document_number' => $dni, 'cuil' => null]);

            $this->auditoria->registrar(AuditEvent::DniCambiado, $actor, $persona, [
                'por' => $porQuien,
                'borro_cuil' => $teniaCuil,
            ]);
        });
    }
}
