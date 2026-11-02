<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\Scholarship;
use App\Models\User;
use App\Support\HomeCard;
use Carbon\CarbonInterface;

/**
 * Arma las cards de la home (sin sesión) y de "Mi panel" (con sesión):
 * Decide que info se debe mostrar, dependiendo de si hay sesion activa, la convocatoria ya abrió,
 * el usuario ya pidió la beca, en que estado está, el boton va al login, esta deshabilitado
 * (no hay periodo de isncripcion vigente) o dice continuar.
 *
 * Decide el estado y el botón de cada una según las fechas de la convocatoria,
 * la sesión y las inscripciones del usuario.
 */
class HomeCardsService
{
    private const FOLLOW_UP = 'follow_up';

    /**
     * @return list<HomeCard>
     */
    public function forGuest(): array
    {
        return $this->build(Call::current(), null, null);
    }

    /**
     * @return list<HomeCard>
     */
    public function forUser(User $user): array
    {
        $call = Call::current();

        return $this->build($call, $this->inscriptionIn($user, $call), $user);
    }

    /**
     * Frase de arriba de "Mi panel": qué falta hacer o cómo viene la convocatoria.
     */
    public function headline(User $user): string
    {
        $call = Call::current();

        if (! $call) {
            return 'Todavía no hay una convocatoria vigente. Cuando se abra, vas a poder inscribirte desde acá.';
        }

        if ($this->inscriptionIn($user, $call)?->scholarships->contains(fn ($requested) => $requested->status->isRequested())) {
            return 'Seguí el estado de cada beca en las tarjetas de abajo.';
        }

        return $call->isOpen()
            ? 'Todavía no iniciaste tu inscripción. Elegí una beca para empezar.'
            : $this->dateNote($call->opens_at, $call->closes_at);
    }

    private function inscriptionIn(User $user, ?Call $call): ?Inscription
    {
        return $call
            ? $user->person?->inscriptions()->where('call_id', $call->id)->with('scholarships')->first()
            : null;
    }

    /**
     * @return list<HomeCard>
     */
    private function build(?Call $call, ?Inscription $inscription, ?User $user): array
    {
        $cards = [];

        foreach (Scholarship::where('is_active', true)->orderBy('sort')->get() as $scholarship) {
            if (config("becas.cards.{$scholarship->code}") === null) {
                continue;
            }

            $requested = $inscription?->scholarships->first(
                fn ($requested) => $requested->scholarship_id === $scholarship->id && $requested->status->isRequested()
            );

            $cards[] = $requested
                ? $this->requestedCard($scholarship->code, $call, $requested->status)
                : $this->scholarshipCard($scholarship->code, $call, $user);
        }

        $cards[] = $this->followUpCard($call, $user);

        return $cards;
    }

    private function requestedCard(string $code, ?Call $call, ScholarshipStatus $status): HomeCard
    {
        return new HomeCard(
            $code,
            $this->period($call),
            $status,
            $status->actionLabel(),
            null, // provisorio: el formulario por pasos se habilita en el sprint 3
            $status === ScholarshipStatus::Borrador ? 'El formulario se habilita en la próxima etapa' : null,
            withdrawUrl: $status->canWithdraw() ? route('inscripciones.destroy', $code) : null,
        );
    }

    private function scholarshipCard(string $code, ?Call $call, ?User $user): HomeCard
    {
        if (! $call) {
            return new HomeCard($code, null, null, 'Inscribirme', null, 'Sin convocatoria vigente');
        }

        $period = $this->period($call);

        if (! $call->isOpen()) {
            return new HomeCard($code, $period, null, 'Inscribirme', null, $this->dateNote($call->opens_at, $call->closes_at));
        }

        // Con sesión el botón inicia la inscripción; sin sesión lleva al login.
        return $user
            ? new HomeCard($code, $period, null, 'Inscribirme', route('inscripciones.store', $code), actionMethod: 'post')
            : new HomeCard($code, $period, null, 'Ingresar para inscribirme', route('login'));
    }

    private function followUpCard(?Call $current, ?User $user): HomeCard
    {
        if (! $user) {
            return new HomeCard(self::FOLLOW_UP, $this->followUpPeriod($current), null, 'Ingresar', route('login'), 'Para becarios de Estudio');
        }

        // El seguimiento es de la convocatoria en la que se aprobó Estudio, no de la vigente.
        $call = $this->approvedStudyCall($user);

        if (! $call) {
            return new HomeCard(self::FOLLOW_UP, $this->followUpPeriod($current), null, 'Cargar seguimiento', null, 'Disponible para becarios de Estudio aprobados');
        }

        $period = $this->followUpPeriod($call);

        if ($call->isFollowUpOpen()) {
            return new HomeCard(self::FOLLOW_UP, $period, null, 'Cargar seguimiento', null);
        }

        $note = $call->follow_up_opens_at
            ? $this->dateNote($call->follow_up_opens_at, $call->follow_up_closes_at)
            : 'Fechas a confirmar';

        return new HomeCard(self::FOLLOW_UP, $period, null, 'Cargar seguimiento', null, $note);
    }

    /**
     * Convocatoria de la inscripción más reciente del usuario con Estudio aprobada, si la tiene.
     */
    private function approvedStudyCall(User $user): ?Call
    {
        return $user->person?->inscriptions()
            ->whereHas('scholarships', fn ($q) => $q
                ->where('status', ScholarshipStatus::Aprobada)
                ->whereHas('scholarship', fn ($q) => $q->where('code', 'study')))
            ->with('call')
            ->latest('call_id')
            ->first()?->call;
    }

    private function period(?Call $call): ?string
    {
        return $call ? $this->range($call->opens_at, $call->closes_at) : null;
    }

    private function followUpPeriod(?Call $call): ?string
    {
        return $call?->follow_up_opens_at && $call->follow_up_closes_at
            ? $this->range($call->follow_up_opens_at, $call->follow_up_closes_at)
            : null;
    }

    private function range(CarbonInterface $from, CarbonInterface $to): string
    {
        return $from->format('d/m/Y').' — '.$to->format('d/m/Y');
    }

    /**
     * "Abre el ..." si todavía no abrió; "Cerró el ..." si ya pasó.
     */
    private function dateNote(CarbonInterface $opensAt, CarbonInterface $closesAt): string
    {
        return now()->lt($opensAt)
            ? 'Abre el '.$opensAt->format('d/m/Y')
            : 'Cerró el '.$closesAt->format('d/m/Y');
    }
}
