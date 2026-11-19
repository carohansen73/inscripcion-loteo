<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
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
    /** Código de la tarjeta de seguimiento (no es una beca, por eso no sale de la tabla `scholarships`). */
    private const FOLLOW_UP = 'follow_up';

    /**
     * Tarjetas de la home pública: nadie logueado. Los botones llevan al login o deshabilitados.
     *
     * @return list<HomeCard>
     */
    public function forGuest(): array
    {
        // current trae la convocatoria vigente o próxima.
        return $this->build(Call::current(), null, null);
    }

    /**
     * Tarjetas de "Mi panel":
     * (estado de cada beca, botón para continuar o darse de baja).
     *
     * @return list<HomeCard>
     */
    public function forUser(User $user): array
    {
        // Convocatoria vigente y la inscripción del alumno en ella (null si todavía no se inscribió).
        $call = Call::current();

        return $this->build($call, $this->inscriptionIn($user, $call), $user);
    }

    /**
     * Frase "subtitulo" de "Mi panel": qué falta hacer o cómo viene la convocatoria.
     */
    public function headline(User $user): string
    {
        if ($user->tieneRolDeAdministracion()) {
            return 'Tu cuenta es de administración: no se inscribe a las becas. Para trabajar con las inscripciones, entrá al panel de administración.';
        }

        $call = Call::current();

        // Caso 1: no hay ninguna convocatoria cargada.
        if (! $call) {
            return 'Todavía no hay una convocatoria vigente. Cuando se abra, vas a poder inscribirte desde acá.';
        }

        // Caso 2: ya pidió al menos una beca (las retiradas no cuentan).
        if ($this->inscriptionIn($user, $call)?->scholarships->contains(fn ($requested) => $requested->status->isRequested())) {
            return 'Seguí el estado de cada beca en las tarjetas de abajo.';
        }

        // Caso 3: no pidió nada; se le dice que empiece o cuándo abre/cerró la convocatoria.
        return $call->isOpen()
            ? 'Todavía no iniciaste tu inscripción. Elegí una beca para empezar.'
            : $this->dateNote($call->opens_at, $call->closes_at);
    }

    /**
     * Inscripción del alumno en esa convocatoria, con sus becas ya cargadas (null si no hay convocatoria
     * o si todavía no se inscribió).
     */
    private function inscriptionIn(User $user, ?Call $call): ?Inscription
    {
        return $call
            ? $user->person?->inscriptions()->where('call_id', $call->id)->with('scholarships')->first()
            : null;
    }

    /**
     * Arma la lista completa: una tarjeta por beca activa y, al final, la de seguimiento.
     * Es lo común entre la home y el panel; lo único que cambia es si hay `$user` e `$inscription`.
     *
     * @return list<HomeCard>
     */
    private function build(?Call $call, ?Inscription $inscription, ?User $user): array
    {
        $cards = [];

        foreach (Scholarship::where('is_active', true)->orderBy('sort')->get() as $scholarship) {
            // Sin su entrada en config/becas.php (imagen, título, color) la beca no se puede dibujar.
            if (config("becas.cards.{$scholarship->code}") === null) {
                continue;
            }

            // ¿El alumno ya pidió ESTA beca (y no la retiró)?
            $requested = $inscription?->scholarships->first(
                fn ($requested) => $requested->scholarship_id === $scholarship->id && $requested->status->isRequested()
            );

            // Si la pidió, la tarjeta muestra su estado; si no, ofrece inscribirse (o ingresar).
            $cards[] = $requested
                ? $this->requestedCard($scholarship->code, $call, $requested)
                : $this->scholarshipCard($scholarship->code, $call, $user);
        }

        $cards[] = $this->followUpCard($call, $user);

        return $cards;
    }

    /**
     * Tarjeta de una beca que el alumno ya pidió: muestra el estado ("Borrador", "En revisión"...),
     * el botón para continuar el formulario (solo si todavía se puede editar) y "Darme de baja".
     */
    private function requestedCard(string $code, ?Call $call, InscriptionScholarship $requested): HomeCard
    {
        $status = $requested->status;

        return new HomeCard(
            $code,
            $this->period($call),
            $status,
            $status->actionLabel(),
            // Mientras se pueda completar, el botón lleva al formulario de ESA beca (cada beca tiene el suyo).
            $status->canEdit($call?->isOpen() ?? false) ? route('inscripcion.comenzar', $code) : null,
            withdrawUrl: $status->canWithdraw() ? route('inscripciones.destroy', $code) : null,
            observation: $requested->observacionVisible(),
        );
    }

    /**
     * Tarjeta de una beca que el alumno todavía no pidió. El botón depende de la fecha y de la sesión:
     * sin convocatoria o fuera de fecha queda deshabilitado con un aviso; abierta, inscribe (con sesión)
     * o lleva al login (sin sesión).
     */
    private function scholarshipCard(string $code, ?Call $call, ?User $user): HomeCard
    {
        // Las cuentas de administración no se inscriben (podrían aprobarse a sí mismas).
        if ($user?->tieneRolDeAdministracion()) {
            return new HomeCard($code, $this->period($call), null, 'Inscribirme', null, 'Las cuentas de administración no se inscriben');
        }

        // Sin convocatoria cargada.
        if (! $call) {
            return new HomeCard($code, null, null, 'Inscribirme', null, 'Sin convocatoria vigente');
        }

        $period = $this->period($call);

        // Todavía no abrió o ya cerró: botón deshabilitado con "Abre el..." / "Cerró el...".
        if (! $call->isOpen()) {
            return new HomeCard($code, $period, null, 'Inscribirme', null, $this->dateNote($call->opens_at, $call->closes_at));
        }

        // Con sesión el botón inicia la inscripción; sin sesión lleva al login.
        return $user
            ? new HomeCard($code, $period, null, 'Inscribirme', route('inscripciones.store', $code), actionMethod: 'post')
            : new HomeCard($code, $period, null, 'Ingresar para inscribirme', route('login'));
    }

    /**
     * Tarjeta de seguimiento de mitad de año. Se muestra siempre, pero hoy el botón queda sin URL en todos
     * los casos (la pantalla de seguimiento todavía no existe); solo cambia el aviso según la situación.
     */
    private function followUpCard(?Call $current, ?User $user): HomeCard
    {
        // Sin sesión: invita a ingresar.
        if (! $user) {
            return new HomeCard(self::FOLLOW_UP, $this->followUpPeriod($current), null, 'Ingresar', route('login'), 'Para becarios de Estudio');
        }

        // El seguimiento es de la convocatoria en la que se aprobó Estudio, no de la vigente.
        $call = $this->approvedStudyCall($user);

        // No tiene Estudio aprobada: no puede entrar al seguimiento.
        if (! $call) {
            return new HomeCard(self::FOLLOW_UP, $this->followUpPeriod($current), null, 'Cargar seguimiento', null, 'Disponible para becarios de Estudio aprobados');
        }

        $period = $this->followUpPeriod($call);

        // Ventana de seguimiento abierta (el enlace se agrega cuando exista la pantalla).
        if ($call->isFollowUpOpen()) {
            return new HomeCard(self::FOLLOW_UP, $period, null, 'Cargar seguimiento', null);
        }

        // Ventana cerrada: se avisa cuándo abre o que las fechas no están definidas.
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

    /**
     * Período de inscripción como texto ("01/12/2026 — 15/03/2027"), o null si no hay convocatoria.
     */
    private function period(?Call $call): ?string
    {
        return $call ? $this->range($call->opens_at, $call->closes_at) : null;
    }

    /**
     * Igual que `period()` pero con las fechas del seguimiento; null si no están cargadas.
     */
    private function followUpPeriod(?Call $call): ?string
    {
        return $call?->follow_up_opens_at && $call->follow_up_closes_at
            ? $this->range($call->follow_up_opens_at, $call->follow_up_closes_at)
            : null;
    }

    /**
     * "dd/mm/aaaa — dd/mm/aaaa".
     */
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
