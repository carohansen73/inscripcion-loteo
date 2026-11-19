<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use App\Enums\HouseholdRelationship;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Support\PedidoDeDocumento;
use Illuminate\Support\Collection;

/**
 * Arma todo lo que muestra la pantalla de detalle de una inscripción en el panel de administración:
 * las becas pedidas, los datos del alumno, la familia con sus ingresos y la suma, los documentos,
 * la cuenta de cobro (sin el CBU entero), el historial año a año, y los hermanos. El historial de cambios (quién hizo qué) no va acá: está en la auditoría.
 *
 * Los documentos salen en dos lugares: las fotos del DNI van con la persona a la que pertenecen (el alumno, la madre, el
 * padre, cada hijo: `dniPorPersona`) y el resto, agrupado (estudios, madre, padre, información extra:
 * `agruparDocumentos()`).
 *
 * Dónde tocar: cada bloque es un método privado; la pantalla está en resources/views/admin/inscripciones/show.blade.php.
 * Los documentos salen de `DocumentosService::pedidos`, el mismo checklist que ve el alumno.
 */
class DetalleAdminService
{
    /** Los tipos de documento que son la foto del DNI: se muestran junto a los datos de cada persona. */
    private const CODIGOS_DEL_DNI = ['dni_front', 'dni_back'];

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
     *     rechazados: Collection<int, PedidoDeDocumento>,
     *     dniPorPersona: Collection<int, Collection<int, PedidoDeDocumento>>,
     *     gruposDeDocumentos: list<array{titulo: string, detalle: ?string, pedidos: Collection<int, PedidoDeDocumento>, total: int, aprobados: int, sinRevisar: int, rechazados: int, faltan: int}>,
     *     cuenta: array<string, mixed>|null,
     *     otrosAnios: Collection<int, Inscription>,
     *     hermanos: Collection<int, array{inscripcion: Inscription, comparten: list<string>}>,
     * }
     */
    public function armar(Inscription $inscripcion): array
    {
        $inscripcion->load(['call', 'applicant.user', 'institution', 'scholarships.scholarship', 'scholarships.decidedBy', 'householdMembers.person.user']);

        $familiares = $this->miembros($inscripcion, HouseholdRelationship::progenitores());
        $documentos = $this->documentos->pedidos($inscripcion);

        return [
            'becas' => $inscripcion->scholarships->filter(fn ($beca) => $beca->status->isRequested())->values(),
            'familiares' => $familiares,
            'hijos' => $this->miembros($inscripcion, [HouseholdRelationship::Hijo]),
            'ingresos' => $this->ingresos($inscripcion, $familiares),
            'documentos' => $documentos,
            'rechazados' => $documentos->filter(fn (PedidoDeDocumento $pedido) => $pedido->documento?->status === DocumentStatus::Rechazado)->values(),
            'dniPorPersona' => $documentos->filter(fn (PedidoDeDocumento $pedido) => $this->esDniDeUnaPersona($pedido))
                ->groupBy(fn (PedidoDeDocumento $pedido) => $pedido->persona->id),
            'gruposDeDocumentos' => $this->agruparDocumentos($inscripcion, $documentos->reject(fn (PedidoDeDocumento $pedido) => $this->esDniDeUnaPersona($pedido))),
            'cuenta' => $this->cuentas->resumenParaAdmin($inscripcion),
            'otrosAnios' => $this->otrosAnios($inscripcion),
            'hermanos' => $this->hermanos($inscripcion, $familiares),
        ];
    }

    /** ¿Es la foto del DNI de una persona ya cargada? (Si todavía no se cargó la persona, queda en su grupo con el aviso de que falta.) */
    private function esDniDeUnaPersona(PedidoDeDocumento $pedido): bool
    {
        return $pedido->persona !== null && in_array($pedido->tipo->code, self::CODIGOS_DEL_DNI, true);
    }

    /**
     * Los documentos (sin las fotos del DNI) separados en grupos para revisarlos de corrido: estudios, la madre, el padre
     * e información extra (y un grupo por hijo y el alumno, si piden algo más que el DNI). Cada grupo trae sus cuentas (cuántos hay, cuántos aprobados, cuántos
     * sin revisar...) para el encabezado. Los grupos vacíos no salen.
     *
     * Dónde tocar: a qué grupo va cada documento y en qué orden salen, en `grupoDe()`.
     *
     * @param  Collection<int, PedidoDeDocumento>  $pedidos
     * @return list<array{titulo: string, detalle: ?string, pedidos: Collection<int, PedidoDeDocumento>, total: int, aprobados: int, sinRevisar: int, rechazados: int, faltan: int}>
     */
    private function agruparDocumentos(Inscription $inscripcion, Collection $pedidos): array
    {
        $grupos = [];

        foreach ($pedidos as $pedido) {
            [$clave, $orden, $titulo] = $this->grupoDe($pedido);

            $grupos[$clave] ??= ['orden' => $orden, 'titulo' => $titulo, 'pedidos' => collect()];
            $grupos[$clave]['pedidos']->push($pedido);
        }

        return collect($grupos)
            ->sortBy('orden')
            ->map(function (array $grupo) use ($inscripcion) {
                $estados = $grupo['pedidos']->map(fn (PedidoDeDocumento $pedido) => $pedido->documento?->status);

                return [
                    'titulo' => $grupo['titulo'],
                    'detalle' => $this->detalleDelGrupo($inscripcion, $grupo['pedidos']),
                    'pedidos' => $grupo['pedidos'],
                    'total' => $grupo['pedidos']->count(),
                    'aprobados' => $estados->filter(fn ($estado) => $estado === DocumentStatus::Aprobado)->count(),
                    'sinRevisar' => $estados->filter(fn ($estado) => $estado === DocumentStatus::Pendiente)->count(),
                    'rechazados' => $estados->filter(fn ($estado) => $estado === DocumentStatus::Rechazado)->count(),
                    'faltan' => $grupo['pedidos']->filter(fn (PedidoDeDocumento $pedido) => $pedido->obligatorio && ! $pedido->estaCompleto())->count(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * A qué grupo va un documento: [clave del grupo, lugar en el orden, título].
     *
     * @return array{0: string, 1: int, 2: string}
     */
    private function grupoDe(PedidoDeDocumento $pedido): array
    {
        return match ($pedido->sujeto) {
            DocumentSubject::Madre => ['madre', 30, 'Madre o tutora'],
            DocumentSubject::Padre => ['padre', 40, 'Padre o tutor'],
            // Un grupo por hijo, en el orden en que se cargaron.
            DocumentSubject::Hijo => ['hijo-'.($pedido->persona?->id ?? 0), 50, 'Hijo o hija: '.($pedido->persona?->full_name ?? 'sin nombre')],
            // Los del alumno, según el paso donde se piden.
            DocumentSubject::Alumno => match ($pedido->paso) {
                FormStep::Estudios => ['estudios', 20, 'Estudios'],
                FormStep::Extra => ['extra', 60, 'Información extra'],
                default => ['alumno', 10, 'Alumno'],
            },
        };
    }

    /** El nombre de la madre o del padre en el encabezado de su grupo (los demás grupos no llevan nada más que el título). */
    private function detalleDelGrupo(Inscription $inscripcion, Collection $pedidos): ?string
    {
        if (! in_array($pedidos->first()->sujeto, [DocumentSubject::Madre, DocumentSubject::Padre], true)) {
            return null;
        }

        // El comprobante de ausencia queda a nombre del alumno: no es la madre o el padre.
        return $pedidos->map(fn (PedidoDeDocumento $pedido) => $pedido->persona)
            ->first(fn ($persona) => $persona !== null && $persona->id !== $inscripcion->applicant_person_id)
            ?->full_name;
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
