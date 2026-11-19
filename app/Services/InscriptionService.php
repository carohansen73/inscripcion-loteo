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

    /** Dónde se recuerda, en la sesión del alumno, la beca cuyo formulario está completando. */
    public const SESION_BECA_ACTIVA = 'beca_activa';

    /**
     * Elige la beca cuyo formulario va a completar el alumno (Estudio o Transporte). Cada beca tiene su propio
     * formulario, con solo lo que ella pide; para la administración también son dos inscripciones separadas.
     */
    public function activar(string $codigoDeBeca): void
    {
        session()->put(self::SESION_BECA_ACTIVA, $codigoDeBeca);
    }

    /**
     * La beca cuyo formulario está completando el alumno ahora: la que eligió en su panel (se recuerda en la sesión) si
     * todavía se puede completar; si no, la primera que se pueda completar (Estudio antes que Transporte); y si no hay
     * ninguna, la que eligió o la primera que sigue pidiendo. Las retiradas no cuentan.
     */
    public function becaActiva(Inscription $inscripcion): ?InscriptionScholarship
    {
        $abierta = $inscripcion->call?->isOpen() ?? false;

        $pedidas = $inscripcion->scholarships
            ->filter(fn ($becaPedida) => $becaPedida->status->isRequested())
            ->sortBy(fn ($becaPedida) => $becaPedida->scholarship->type() === ScholarshipType::Estudio ? 0 : 1)
            ->values();

        $elegida = $pedidas->first(fn ($becaPedida) => $becaPedida->scholarship->code === session(self::SESION_BECA_ACTIVA));
        $editables = $pedidas->filter(fn ($becaPedida) => $becaPedida->status->canEdit($abierta));

        if ($elegida !== null && $editables->contains($elegida)) {
            return $elegida;
        }

        return $editables->first() ?? $elegida ?? $pedidas->first();
    }

    /**
     * Las reglas del formulario del alumno: las de la beca que está completando (ver `becaActiva`). Estudio y Transporte
     * no se mezclan: quien completa Transporte no ve ni cambia lo que es solo de Estudio (hijos, ingresos, datos extra...).
     *
     * Con `$todasLasPedidas` se miran todas las becas que sigue pidiendo, aunque ya estén enviadas (lo usa la
     * administración, para ver cada inscripción con las reglas de todo lo pedido).
     */
    public function tipoQueRige(Inscription $inscripcion, bool $todasLasPedidas = false): ?ScholarshipType
    {
        return ScholarshipType::governing($this->becasDelFormulario($inscripcion, $todasLasPedidas)->map(fn ($becaPedida) => $becaPedida->scholarship->type()));
    }

    /**
     * ¿Hay que pedirle el valor del pasaje? Es un dato de Transporte: se pide solo en el formulario de esa beca.
     */
    public function pideValorDelPasaje(Inscription $inscripcion): bool
    {
        return $this->becasDelFormulario($inscripcion)->contains(fn ($becaPedida) => $becaPedida->scholarship->type()->pideValorDelPasaje());
    }

    /**
     * Las becas pedidas que tiene en cuenta el formulario del alumno: solo la activa. Con `$todasLasPedidas`, todas las
     * que sigue pidiendo.
     *
     * @return Collection<int, InscriptionScholarship>
     */
    public function becasDelFormulario(Inscription $inscripcion, bool $todasLasPedidas = false): Collection
    {
        if ($todasLasPedidas) {
            return $inscripcion->scholarships->filter(fn ($becaPedida) => $becaPedida->status->isRequested())->values();
        }

        return collect([$this->becaActiva($inscripcion)])->filter()->values();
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
