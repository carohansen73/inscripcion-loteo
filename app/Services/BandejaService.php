<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;
use Illuminate\Support\Collection;

/**
 * El listado de inscripciones del panel de administración: las becas pedidas de una beca (Estudio o
 * Transporte) en la convocatoria actual, ya enviadas, con buscador y filtros. Una fila por beca pedida,
 * porque el estado vive ahí.
 *
 * Dos marcas para que la administración sepa dónde hay algo por hacer (se muestran en el listado):
 *  - "!" (`hay_rechazados`): la beca está en revisión y tiene documentos rechazados, o sea que falta pedirle al alumno
 *    que los corrija ("Pedir correcciones"). Se calcula solo para las filas de la página que se está mirando.
 *  - "Corregida" (`corrected_at`): el alumno volvió a enviar después de que se le pidieron correcciones.
 *
 * Dónde tocar: los filtros se agregan en `aplicarFiltros()` (y en App\Http\Requests\Admin\InscriptionListRequest);
 * el orden, en `listar()`; el tamaño de página, en `POR_PAGINA`.
 */
class BandejaService
{
    private const POR_PAGINA = 25;

    public function __construct(private readonly DocumentosService $documentos) {}

    /**
     * @param  array{buscar?: string, estado?: string, institucion?: int, revisada_por?: string, renovacion?: string, hermanos?: string, corregida?: string}  $filtros
     * @return LengthAwarePaginator<int, InscriptionScholarship>
     */
    public function listar(Scholarship $beca, array $filtros): LengthAwarePaginator
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return new Paginador([], 0, self::POR_PAGINA);
        }

        $consulta = $this->enviadasDeLaConvocatoria($beca)
            ->with(['inscription.applicant', 'inscription.institution', 'decidedBy', 'scholarship']);

        $this->aplicarFiltros($consulta, $filtros);

        // Las más viejas primero: así se atienden en el orden en que llegaron.
        $pagina = $consulta
            ->orderBy(Inscription::select('submitted_at')->whereColumn('inscriptions.id', 'inscription_scholarships.inscription_id'))
            ->orderBy('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();

        $pagina->getCollection()->each(fn (InscriptionScholarship $fila) => $fila->setAttribute(
            'hay_rechazados',
            $fila->status === ScholarshipStatus::EnRevision && $this->documentos->rechazados($fila->inscription, $fila->scholarship->type())->isNotEmpty(),
        ));

        return $pagina;
    }

    /**
     * Cuántas becas enviadas hay en cada estado (convocatoria actual), para los botones de arriba del listado.
     * No depende de los demás filtros: es siempre el total de esa beca.
     *
     * @return array<string, int> estado => cantidad (con todos los estados, aunque sea 0)
     */
    public function contarPorEstado(Scholarship $beca): array
    {
        $cantidades = $this->enviadasDeLaConvocatoria($beca)
            ->selectRaw('status, count(*) as cantidad')
            ->groupBy('status')
            ->pluck('cantidad', 'status');

        $resultado = [];

        foreach (ScholarshipStatus::enviadas() as $estado) {
            $resultado[$estado->value] = (int) $cantidades->get($estado->value, 0);
        }

        return $resultado;
    }

    /**
     * Los administradores que ya decidieron alguna beca de este listado (para el filtro "revisada por").
     *
     * @return Collection<int, User>
     */
    public function revisores(Scholarship $beca): Collection
    {
        return User::query()
            ->whereIn('id', $this->enviadasDeLaConvocatoria($beca)->whereNotNull('decided_by')->select('decided_by'))
            ->orderBy('email')
            ->get(['id', 'email']);
    }

    /**
     * Las becas pedidas de esa beca, ya enviadas, en la convocatoria actual (sin convocatoria, ninguna).
     *
     * @return Builder<InscriptionScholarship>
     */
    private function enviadasDeLaConvocatoria(Scholarship $beca): Builder
    {
        return InscriptionScholarship::query()
            ->where('scholarship_id', $beca->id)
            ->whereIn('status', array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas()))
            ->whereHas('inscription', fn (Builder $inscripcion) => $inscripcion->where('call_id', Call::current()?->id));
    }

    /**
     * @param  Builder<InscriptionScholarship>  $consulta
     * @param  array{buscar?: string, estado?: string, institucion?: int, revisada_por?: string, renovacion?: string, hermanos?: string, corregida?: string}  $filtros
     */
    private function aplicarFiltros(Builder $consulta, array $filtros): void
    {
        if (isset($filtros['revisada_por'])) {
            $filtros['revisada_por'] === 'ninguno'
                ? $consulta->whereNull('decided_by')
                : $consulta->where('decided_by', (int) $filtros['revisada_por']);
        }

        foreach (['renovacion' => 'renovacion', 'hermanos' => 'conHermanos'] as $filtro => $scope) {
            if (isset($filtros[$filtro])) {
                $filtros[$filtro] === 'si'
                    ? $consulta->whereHas('inscription', fn (Builder $inscripcion) => $inscripcion->{$scope}())
                    : $consulta->whereDoesntHave('inscription', fn (Builder $inscripcion) => $inscripcion->{$scope}());
            }
        }

        if (isset($filtros['estado'])) {
            $consulta->where('status', $filtros['estado']);
        }

        // Las que el alumno corrigió y todavía nadie volvió a revisar.
        if (isset($filtros['corregida'])) {
            $consulta->where('status', ScholarshipStatus::EnRevision)->whereNotNull('corrected_at');
        }

        if (isset($filtros['institucion'])) {
            $consulta->whereHas('inscription', fn (Builder $inscripcion) => $inscripcion->where('institution_id', $filtros['institucion']));
        }

        if (isset($filtros['buscar'])) {
            $texto = '%'.addcslashes($filtros['buscar'], '%_\\').'%';

            // Cada palabra puede estar en el nombre, el apellido, el DNI, el CUIL o el número de inscripción.
            $consulta->whereHas('inscription', function (Builder $inscripcion) use ($texto, $filtros) {
                $inscripcion->where('reference', 'like', $texto)
                    ->orWhereHas('applicant', fn (Builder $persona) => $persona->buscar($filtros['buscar']));
            });
        }
    }
}
