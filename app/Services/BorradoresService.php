<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;

/**
 * Los borradores de la convocatoria actual: inscripciones que el alumno empezó y todavía no envió. Los
 * administradores comunes no los ven (trabajan solo con lo enviado); los ve quien tenga el permiso
 * `ver_borradores`, y quien tenga `habilitar_borradores` puede dejar que el alumno los complete y los envíe
 * aunque la convocatoria ya haya cerrado.
 *
 * "Habilitar" pasa la beca de borrador a "incompleta" con un aviso fijo para el alumno: es lo mismo que pedir
 * correcciones (el alumno vuelve a poder editar sin importar la fecha y, al reenviar, pasa a revisión), así
 * que se hace con `DecisionService`. Quien nunca empezó no tiene borrador y por eso no aparece ni se puede habilitar.
 *
 * Dónde tocar: el texto que recibe el alumno, en `TEXTO_HABILITACION`; el tamaño de página, en `POR_PAGINA`;
 * los permisos, en `UserPermission` (por defecto solo el superadmin).
 */
class BorradoresService
{
    private const POR_PAGINA = 25;

    public const TEXTO_HABILITACION = 'La Oficina de Becas habilitó tu inscripción para que puedas completarla y enviarla.';

    public function __construct(private readonly DecisionService $decision) {}

    /**
     * @param  array{buscar?: string, beca?: string}  $filtros
     * @return LengthAwarePaginator<int, InscriptionScholarship>
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return new Paginador([], 0, self::POR_PAGINA);
        }

        $consulta = InscriptionScholarship::query()
            ->where('status', ScholarshipStatus::Borrador->value)
            ->whereHas('inscription', fn (Builder $inscripcion) => $inscripcion->where('call_id', $convocatoria->id))
            ->with(['inscription.applicant', 'scholarship']);

        if (isset($filtros['beca'])) {
            $consulta->whereHas('scholarship', fn (Builder $beca) => $beca->where('code', $filtros['beca']));
        }

        if (isset($filtros['buscar'])) {
            $consulta->whereHas('inscription.applicant', fn (Builder $persona) => $persona->buscar($filtros['buscar']));
        }

        // Las que empezaron antes, primero.
        return $consulta
            ->orderBy(Inscription::select('created_at')->whereColumn('inscriptions.id', 'inscription_scholarships.inscription_id'))
            ->orderBy('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();
    }

    /**
     * Deja que el alumno complete y envíe esa beca: pasa a "incompleta" y le llega el aviso por mail.
     */
    public function habilitar(InscriptionScholarship $becaPedida, User $administrador): void
    {
        $this->decision->decidir(
            $becaPedida,
            $administrador,
            ScholarshipStatus::Incompleta,
            self::TEXTO_HABILITACION,
            $becaPedida->admin_note,
        );
    }
}
