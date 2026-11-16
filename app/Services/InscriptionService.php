<?php

namespace App\Services;

use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Exceptions\InscriptionNotAllowedException;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Alta y baja de becas en la inscripción del alumno.
 *
 * Hay una sola inscripción por persona y convocatoria, que agrupa las becas pedidas
 * (`inscription_scholarships`). Cada hecho queda en el historial (`inscription_events`) con quién
 * lo hizo, para poder responder después "¿quién la eliminó?".
 */
class InscriptionService
{
    /**
     * Inscripción del alumno en la convocatoria vigente (null si no la tiene o la eliminó).
     */
    public function currentFor(User $user): ?Inscription
    {
        $call = Call::current();

        return $call
            ? $user->person?->inscriptions()->where('call_id', $call->id)->with(['call', 'scholarships.scholarship'])->first()
            : null;
    }

    /**
     * La beca cuyas reglas rigen el formulario: Estudio si la sigue pidiendo (aunque también pida
     * Transporte), si no la que quede. Las becas retiradas no cuentan.
     */
    public function tipoQueRige(Inscription $inscripcion): ?ScholarshipType
    {
        return ScholarshipType::governing($this->tiposPedidos($inscripcion));
    }

    /**
     * ¿Hay que pedirle el valor del pasaje? Es un dato de Transporte, así que se pide aunque también
     * haya pedido Estudio y sea esa la beca que rige el resto del formulario.
     */
    public function pideValorDelPasaje(Inscription $inscripcion): bool
    {
        return $this->tiposPedidos($inscripcion)->contains(fn (ScholarshipType $tipo) => $tipo->pideValorDelPasaje());
    }

    /**
     * Los tipos de beca que el alumno sigue pidiendo (las retiradas no cuentan).
     *
     * @return Collection<int, ScholarshipType>
     */
    private function tiposPedidos(Inscription $inscripcion): Collection
    {
        return $inscripcion->scholarships
            ->filter(fn ($becaPedida) => $becaPedida->status->isRequested())
            ->map(fn ($becaPedida) => $becaPedida->scholarship->type())
            ->values();
    }

    /**
     * El alumno pide una beca. Crea la inscripción de la convocatoria vigente si no la tenía, o la
     * restaura si la había eliminado. Pedir una beca que ya tiene no hace nada.
     *
     * @throws InscriptionNotAllowedException
     */
    public function enroll(User $user, Scholarship $scholarship): InscriptionScholarship
    {
        // Quien administra no se inscribe: podría aprobarse a sí mismo.
        if ($user->tieneRolDeAdministracion()) {
            throw new InscriptionNotAllowedException('Las cuentas de administración no pueden inscribirse a una beca.');
        }

        $person = $user->person
            ?? throw new InscriptionNotAllowedException('Tu cuenta no tiene datos personales cargados.');

        if (! $scholarship->is_active) {
            throw new InscriptionNotAllowedException('Esa beca no está disponible.');
        }

        $call = Call::current();

        if (! $call?->isOpen()) {
            throw new InscriptionNotAllowedException('La convocatoria no está abierta.');
        }

        return DB::transaction(function () use ($user, $person, $call, $scholarship) {
            $inscription = $this->findOrCreateInscription($user, $person, $call);

            $requested = $inscription->scholarships()->where('scholarship_id', $scholarship->id)->first();

            if ($requested?->status->isRequested()) {
                return $requested;
            }

            $from = $requested?->status;

            if ($requested) {
                $requested->forceFill(['status' => ScholarshipStatus::Borrador])->save();
            } else {
                $requested = $inscription->scholarships()->create(['scholarship_id' => $scholarship->id]);
            }

            $this->record($inscription, InscriptionEventType::BecaAgregada, $user, $requested, $from?->value, ScholarshipStatus::Borrador->value);

            return $requested;
        });
    }

    /**
     * El alumno se da de baja de una beca. Si era la última, se cierra la inscripción: se borra lo
     * pesado y sensible de ese año y la inscripción queda eliminada (no visible), con su historial.
     */
    public function withdraw(User $user, InscriptionScholarship $requested): void
    {
        DB::transaction(function () use ($user, $requested) {
            $inscription = $requested->inscription;
            $from = $requested->status;

            $requested->forceFill(['status' => ScholarshipStatus::Retirada])->save();

            $this->record($inscription, InscriptionEventType::BecaRetirada, $user, $requested, $from->value, ScholarshipStatus::Retirada->value);

            $stillRequested = $inscription->scholarships()
                ->where('status', '!=', ScholarshipStatus::Retirada->value)
                ->exists();

            if (! $stillRequested) {
                $this->close($user, $inscription);
            }
        });
    }

    private function findOrCreateInscription(User $user, Person $person, Call $call): Inscription
    {
        $find = fn () => Inscription::withTrashed()
            ->where('applicant_person_id', $person->id)
            ->where('call_id', $call->id)
            ->lockForUpdate()
            ->first();

        $inscription = $find();

        if ($inscription?->trashed()) {
            $inscription->restore();
            $this->record($inscription, InscriptionEventType::InscripcionRestaurada, $user);
        }

        if ($inscription) {
            return $inscription;
        }

        try {
            $inscription = (new Inscription)->forceFill([
                'applicant_person_id' => $person->id,
                'call_id' => $call->id,
            ]);
            $inscription->save();
        } catch (UniqueConstraintViolationException) {
            // Dos pedidos a la vez (doble clic): gana el primero y este usa esa inscripción.
            return $find();
        }

        $this->record($inscription, InscriptionEventType::InscripcionCreada, $user);

        return $inscription;
    }

    /**
     * "Elimina" la inscripción sin becas pedidas. SE CONSERVA LA FILA EN LA TABLA INSCRIPTIONS, sus becas
     * y el historial (constancia de quién la dio de baja); se borra lo que no hace falta guardar:
     * los archivos y documentos de ese año y la familia cargada. La persona y sus documentos permanentes
     * (DNI, plan de estudios) no se tocan.
     */
    private function close(User $user, Inscription $inscription): void
    {
        foreach ($inscription->documents()->withTrashed()->get() as $document) {
            Storage::disk($document->disk)->delete($document->path);
            $document->forceDelete();
        }

        $inscription->householdMembers()->delete();

        $this->record($inscription, InscriptionEventType::InscripcionEliminada, $user);

        $inscription->delete();
    }

    private function record(
        Inscription $inscription,
        InscriptionEventType $type,
        User $actor,
        ?InscriptionScholarship $requested = null,
        ?string $from = null,
        ?string $to = null,
    ): void {
        InscriptionEvent::create([
            'inscription_id' => $inscription->id,
            'inscription_scholarship_id' => $requested?->id,
            'type' => $type,
            'from_value' => $from,
            'to_value' => $to,
            'visible_to_applicant' => true,
            'actor_id' => $actor->id,
        ]);
    }
}
