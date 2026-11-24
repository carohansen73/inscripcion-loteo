<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\DocumentSubject;
use App\Enums\FamilySlot;
use App\Enums\FormStep;
use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipType;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Support\PedidoDeDocumento;
use Illuminate\Support\Collection;

/**
 * Arma todo lo que muestra la pantalla de detalle de una inscripción en el panel de administración:
 * las becas pedidas, los datos del alumno, la familia con sus ingresos y la suma, los documentos,
 * la cuenta de cobro (sin el CBU entero), el historial año a año, y los familiares que también se inscribieron (hermanos, madre o padre). El historial de cambios (quién hizo qué) no va acá: está en la auditoría.
 *
 * La ficha es de UNA beca (Estudio o Transporte), aunque el alumno haya pedido las dos: para la administración son dos
 * inscripciones separadas, aunque por dentro compartan los datos para no duplicarlos. Cada ficha muestra solo lo que esa
 * beca pide (Transporte no muestra hijos, ingresos ni datos extra) y solo sus documentos y su decisión.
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
        private readonly FamiliaService $familia,
    ) {}

    /**
     * La dirección de la ficha de una inscripción, de la beca que se quiere ver (`?beca=study`) y, si se pasa, con el ancla
     * de la sección. Sin beca, la ficha abre la de Estudio si la pidió, o la que tenga.
     */
    public static function url(Inscription $inscripcion, ?ScholarshipType $tipo = null, ?string $ancla = null): string
    {
        return route('admin.inscripciones.ver', array_filter([$inscripcion, 'beca' => $tipo?->value])).($ancla ? '#'.$ancla : '');
    }

    /**
     * @return array{
     *     tipo: ScholarshipType,
     *     tiposPedidos: list<ScholarshipType>,
     *     todasLasBecas: Collection<int, InscriptionScholarship>,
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
     *     familiaresInscriptos: Collection<int, array{inscripcion: Inscription, relaciones: list<string>}>,
     * }
     */
    public function armar(Inscription $inscripcion, ?ScholarshipType $tipo = null): array
    {
        $inscripcion->load(['call', 'applicant.user', 'institution', 'scholarships.scholarship', 'scholarships.decidedBy', 'householdMembers.person.user']);

        $todasLasBecas = $inscripcion->scholarships->filter(fn ($beca) => $beca->status->isRequested())->values();
        $tiposPedidos = $todasLasBecas->map(fn ($beca) => $beca->scholarship->type())->unique()->sortBy(fn (ScholarshipType $tipoPedido) => $tipoPedido === ScholarshipType::Estudio ? 0 : 1)->values();

        // La beca que se mira: la que se pidió por la dirección, o Estudio (si la pidió) o la que tenga.
        $tipo = $tipo !== null && $tiposPedidos->contains($tipo) ? $tipo : ($tiposPedidos->first() ?? ScholarshipType::Estudio);

        $familiares = $this->familiaDeLaBeca($inscripcion, $tipo);
        $documentos = $this->documentos->pedidosDeLaBeca($inscripcion, $tipo);

        return [
            'tipo' => $tipo,
            'tiposPedidos' => $tiposPedidos->all(),
            'todasLasBecas' => $todasLasBecas,
            'becas' => $todasLasBecas->filter(fn ($beca) => $beca->scholarship->type() === $tipo)->values(),
            'familiares' => $familiares,
            // Los hijos solo los pide Estudio: en la ficha de Transporte no se muestran.
            'hijos' => $tipo->pideHijos() ? $this->miembros($inscripcion, [HouseholdRelationship::Hijo]) : collect(),
            'ingresos' => $this->ingresos($inscripcion, $familiares),
            'documentos' => $documentos,
            'rechazados' => $documentos->filter(fn (PedidoDeDocumento $pedido) => $pedido->documento?->status === DocumentStatus::Rechazado)->values(),
            'dniPorPersona' => $documentos->filter(fn (PedidoDeDocumento $pedido) => $this->esDniDeUnaPersona($pedido))
                ->groupBy(fn (PedidoDeDocumento $pedido) => $pedido->persona->id),
            'gruposDeDocumentos' => $this->agruparDocumentos($inscripcion, $documentos->reject(fn (PedidoDeDocumento $pedido) => $this->esDniDeUnaPersona($pedido))),
            'cuenta' => $this->cuentas->resumenParaAdmin($inscripcion),
            'otrosAnios' => $this->otrosAnios($inscripcion),
            'familiaresInscriptos' => $this->familiaresInscriptos($inscripcion, $familiares),
        ];
    }

    /**
     * La madre y el padre que muestra la ficha de esa beca. Transporte pide una sola persona (la que eligió el alumno
     * entre los que ya cargó): no se muestran los dos aunque Estudio haya cargado a ambos.
     *
     * @return Collection<int, HouseholdMember>
     */
    private function familiaDeLaBeca(Inscription $inscripcion, ScholarshipType $tipo): Collection
    {
        $pideUnSoloProgenitor = in_array(FamilySlot::Progenitor, $tipo->casillerosAPedir($inscripcion->applicant->isMinor()), true);

        if (! $pideUnSoloProgenitor) {
            return $this->miembros($inscripcion, HouseholdRelationship::progenitores());
        }

        $elegido = $this->familia->elegidoParaTransporte($inscripcion);

        return $this->miembros($inscripcion, HouseholdRelationship::progenitores())
            ->filter(fn (HouseholdMember $miembro) => $miembro->id === $elegido?->id)
            ->values();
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
     * Los familiares que también se inscribieron: otras inscripciones enviadas de la misma convocatoria que tienen que
     * ver con esta. Para cada una se dice por qué (`relaciones`):
     *  - hermano o hermana: comparten madre o padre (la misma persona, que se reutiliza por DNI);
     *  - la madre o el padre de este alumno se inscribió como alumno;
     *  - este alumno figura como madre o padre en esa inscripción (es su hijo o hija).
     *
     * @param  Collection<int, HouseholdMember>  $familiares
     * @return Collection<int, array{inscripcion: Inscription, relaciones: list<string>}>
     */
    private function familiaresInscriptos(Inscription $inscripcion, Collection $familiares): Collection
    {
        $personas = $familiares->pluck('person_id')->filter();
        $vinculoPorPersona = $familiares->whereNotNull('person_id')->keyBy('person_id');
        $progenitores = array_map(fn (HouseholdRelationship $vinculo) => $vinculo->value, HouseholdRelationship::progenitores());

        $enviadasDeLaConvocatoria = fn () => Inscription::enviada()
            ->where('call_id', $inscripcion->call_id)
            ->whereKeyNot($inscripcion->id)
            ->with(['applicant', 'scholarships.scholarship', 'householdMembers']);

        /** @var array<int, array{inscripcion: Inscription, relaciones: list<string>}> $encontradas */
        $encontradas = [];
        $anotar = function (Inscription $otra, string $relacion) use (&$encontradas) {
            $encontradas[$otra->id] ??= ['inscripcion' => $otra, 'relaciones' => []];
            $encontradas[$otra->id]['relaciones'][] = $relacion;
        };

        if ($personas->isNotEmpty()) {
            // Hermanos: comparten madre o padre.
            $enviadasDeLaConvocatoria()
                ->whereHas('householdMembers', fn ($miembros) => $miembros->whereIn('person_id', $personas))
                ->get()
                ->each(function (Inscription $hermano) use ($vinculoPorPersona, $anotar) {
                    $comparten = $hermano->householdMembers
                        ->filter(fn (HouseholdMember $miembro) => $miembro->person_id !== null && $vinculoPorPersona->has($miembro->person_id))
                        ->map(fn (HouseholdMember $miembro) => $vinculoPorPersona[$miembro->person_id]->relationship->titulo())
                        ->unique()
                        ->implode(', ');

                    $anotar($hermano, "Hermano o hermana (comparten: {$comparten})");
                });

            // Su madre o su padre se inscribió como alumno.
            $enviadasDeLaConvocatoria()
                ->whereIn('applicant_person_id', $personas)
                ->get()
                ->each(fn (Inscription $progenitor) => $anotar(
                    $progenitor,
                    'Es su '.($vinculoPorPersona[$progenitor->applicant_person_id]->relationship === HouseholdRelationship::Madre ? 'madre' : 'padre'),
                ));
        }

        // Este alumno figura como madre o padre de otro alumno inscripto.
        $enviadasDeLaConvocatoria()
            ->whereHas('householdMembers', fn ($miembros) => $miembros
                ->where('person_id', $inscripcion->applicant_person_id)
                ->whereIn('relationship', $progenitores))
            ->get()
            ->each(fn (Inscription $hijo) => $anotar($hijo, 'Es su hijo o hija'));

        return collect($encontradas)->map(fn (array $datos) => [
            'inscripcion' => $datos['inscripcion'],
            'relaciones' => array_values(array_unique($datos['relaciones'])),
        ])->values();
    }
}
