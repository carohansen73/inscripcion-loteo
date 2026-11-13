<?php

namespace App\Services;

use App\Enums\HouseholdRelationship;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Support\PedidoDeDocumento;
use Illuminate\Support\Collection;

/**
 * Arma todo lo que muestra la pantalla de detalle de una inscripción en el panel de administración:
 * las becas pedidas, los datos del alumno, la familia con sus ingresos y la suma, los documentos,
 * la cuenta de cobro (sin el CBU entero), el historial año a año, los hermanos y el historial de cambios.
 *
 * Dónde tocar: cada bloque es un método privado; la pantalla está en resources/views/admin/inscripciones/show.blade.php.
 * Los documentos salen de `DocumentosService::pedidos`, el mismo checklist que ve el alumno.
 */
class DetalleAdminService
{
    public function __construct(
        private readonly DocumentosService $documentos,
        private readonly CuentaDeCobroService $cuentas,
    ) {}

    /**
     * @return array{
     *     becas: Collection<int, InscriptionScholarship>,
     *     familiares: Collection<int, HouseholdMember>,
     *     hijos: Collection<int, HouseholdMember>,
     *     ingresos: array{familia: float, alumno: float, total: float},
     *     documentos: Collection<int, PedidoDeDocumento>,
     *     cuenta: array<string, mixed>|null,
     *     otrosAnios: Collection<int, Inscription>,
     *     hermanos: Collection<int, array{inscripcion: Inscription, comparten: list<string>}>,
     *     eventos: Collection<int, InscriptionEvent>,
     * }
     */
    public function armar(Inscription $inscripcion): array
    {
        $inscripcion->load(['call', 'applicant.user', 'institution', 'scholarships.scholarship', 'scholarships.decidedBy', 'householdMembers.person.user']);

        $familiares = $this->miembros($inscripcion, HouseholdRelationship::progenitores());

        return [
            'becas' => $inscripcion->scholarships->filter(fn ($beca) => $beca->status->isRequested())->values(),
            'familiares' => $familiares,
            'hijos' => $this->miembros($inscripcion, [HouseholdRelationship::Hijo]),
            'ingresos' => $this->ingresos($inscripcion, $familiares),
            'documentos' => $this->documentos->pedidos($inscripcion)
                ->each(fn (PedidoDeDocumento $pedido) => $pedido->documento?->load('reviewedBy')),
            'cuenta' => $this->cuentas->resumenParaAdmin($inscripcion),
            'otrosAnios' => $this->otrosAnios($inscripcion),
            'hermanos' => $this->hermanos($inscripcion, $familiares),
            'eventos' => $inscripcion->events()->with('actor.person')->orderByDesc('id')->get(),
        ];
    }

    /**
     * Los integrantes del grupo familiar de esos vínculos, en el orden en que se piden (madre, padre).
     *
     * @param  list<HouseholdRelationship>  $vinculos
     * @return Collection<int, HouseholdMember>
     */
    private function miembros(Inscription $inscripcion, array $vinculos): Collection
    {
        return $inscripcion->householdMembers
            ->filter(fn (HouseholdMember $miembro) => in_array($miembro->relationship, $vinculos, true))
            ->sortBy(fn (HouseholdMember $miembro) => array_search($miembro->relationship, $vinculos, true))
            ->values();
    }

    /**
     * Los ingresos declarados a mano: los de los familiares presentes, los del alumno y la suma de todos.
     * Quien se declaró ausente o no cargó el dato no suma.
     *
     * @param  Collection<int, HouseholdMember>  $familiares
     * @return array{familia: float, alumno: float, total: float}
     */
    private function ingresos(Inscription $inscripcion, Collection $familiares): array
    {
        $familia = round((float) $familiares->where('is_absent', false)->sum('declared_income'), 2);
        $alumno = round((float) $inscripcion->declared_income, 2);

        return ['familia' => $familia, 'alumno' => $alumno, 'total' => round($familia + $alumno, 2)];
    }

    /**
     * Las inscripciones enviadas del mismo alumno en otras convocatorias, de la más nueva a la más vieja.
     *
     * @return Collection<int, Inscription>
     */
    private function otrosAnios(Inscription $inscripcion): Collection
    {
        return Inscription::enviada()
            ->where('applicant_person_id', $inscripcion->applicant_person_id)
            ->whereKeyNot($inscripcion->id)
            ->with(['call', 'scholarships.scholarship'])
            ->get()
            ->sortByDesc(fn (Inscription $otra) => $otra->call->year)
            ->values();
    }

    /**
     * Los hermanos: otras inscripciones enviadas de la misma convocatoria que comparten madre, padre o
     * padre con esta (misma persona, que se reutiliza por DNI). Para cada una se dice cuáles comparten.
     *
     * @param  Collection<int, HouseholdMember>  $familiares
     * @return Collection<int, array{inscripcion: Inscription, comparten: list<string>}>
     */
    private function hermanos(Inscription $inscripcion, Collection $familiares): Collection
    {
        $personas = $familiares->pluck('person_id')->filter();

        if ($personas->isEmpty()) {
            return collect();
        }

        $vinculoPorPersona = $familiares->whereNotNull('person_id')->keyBy('person_id');

        return Inscription::enviada()
            ->where('call_id', $inscripcion->call_id)
            ->whereKeyNot($inscripcion->id)
            ->whereHas('householdMembers', fn ($miembros) => $miembros->whereIn('person_id', $personas))
            ->with(['applicant', 'scholarships.scholarship', 'householdMembers'])
            ->get()
            ->map(fn (Inscription $hermano) => [
                'inscripcion' => $hermano,
                'comparten' => $hermano->householdMembers
                    ->filter(fn (HouseholdMember $miembro) => $miembro->person_id !== null && $vinculoPorPersona->has($miembro->person_id))
                    ->map(fn (HouseholdMember $miembro) => $vinculoPorPersona[$miembro->person_id]->relationship->titulo())
                    ->unique()
                    ->values()
                    ->all(),
            ])
            ->values();
    }
}
