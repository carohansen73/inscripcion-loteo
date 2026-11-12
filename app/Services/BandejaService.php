<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;

/**
 * El listado de inscripciones del panel de administración: las becas pedidas de una beca (Estudio o
 * Transporte) en la convocatoria actual, ya enviadas, con buscador y filtros. Una fila por beca pedida,
 * porque el estado vive ahí.
 *
 * Dónde tocar: los filtros se agregan en `aplicarFiltros()` (y en App\Http\Requests\Admin\InscriptionListRequest);
 * el orden, en `listar()`; el tamaño de página, en `POR_PAGINA`.
 */
class BandejaService
{
    private const POR_PAGINA = 25;

    /**
     * @param  array{buscar?: string, estado?: string, institucion?: int}  $filtros
     * @return LengthAwarePaginator<int, InscriptionScholarship>
     */
    public function listar(Scholarship $beca, array $filtros): LengthAwarePaginator
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return new Paginador([], 0, self::POR_PAGINA);
        }

        $consulta = InscriptionScholarship::query()
            ->where('scholarship_id', $beca->id)
            ->whereIn('status', array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas()))
            ->whereHas('inscription', fn (Builder $inscripcion) => $inscripcion->where('call_id', $convocatoria->id))
            ->with(['inscription.applicant', 'inscription.institution', 'decidedBy']);

        $this->aplicarFiltros($consulta, $filtros);

        // Las más viejas primero: así se atienden en el orden en que llegaron.
        return $consulta
            ->orderBy(Inscription::select('submitted_at')->whereColumn('inscriptions.id', 'inscription_scholarships.inscription_id'))
            ->orderBy('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();
    }

    /**
     * @param  Builder<InscriptionScholarship>  $consulta
     * @param  array{buscar?: string, estado?: string, institucion?: int}  $filtros
     */
    private function aplicarFiltros(Builder $consulta, array $filtros): void
    {
        if (isset($filtros['estado'])) {
            $consulta->where('status', $filtros['estado']);
        }

        if (isset($filtros['institucion'])) {
            $consulta->whereHas('inscription', fn (Builder $inscripcion) => $inscripcion->where('institution_id', $filtros['institucion']));
        }

        if (isset($filtros['buscar'])) {
            $texto = '%'.addcslashes($filtros['buscar'], '%_\\').'%';

            // Cada palabra puede estar en el nombre, el apellido, el DNI, el CUIL o el número de inscripción.
            $consulta->whereHas('inscription', function (Builder $inscripcion) use ($texto) {
                $inscripcion->where('reference', 'like', $texto)
                    ->orWhereHas('applicant', fn (Builder $persona) => $persona
                        ->where('first_name', 'like', $texto)
                        ->orWhere('last_name', 'like', $texto)
                        ->orWhereRaw("concat(first_name, ' ', last_name) like ?", [$texto])
                        ->orWhere('document_number', 'like', $texto)
                        ->orWhere('cuil', 'like', $texto));
            });
        }
    }
}
