<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Models\Inscription;
use App\Models\ScholarshipHistory;
use App\Support\FilaDelHistorial;
use Illuminate\Support\Collection;

/**
 * Arma el historial de becas de un alumno para el detalle de la inscripción (solo lo ven los administradores):
 *   - las becas aprobadas en el sitio viejo (tabla `scholarship_history`, se busca por DNI), y
 *   - las otras inscripciones enviadas del sitio nuevo (de otras convocatorias).
 * Las dos fuentes salen como `FilaDelHistorial`, de la más nueva a la más vieja. Los años nuevos NO se copian a la tabla
 * del sitio viejo: salen siempre de las inscripciones.
 *
 * Dónde tocar: qué se muestra de cada fuente, en `filasDelSitioViejo` y `filasDelSitioNuevo`.
 */
class HistorialDelAlumnoService
{
    /**
     * @return Collection<int, FilaDelHistorial>
     */
    public function filasDelAlumno(Inscription $inscripcion): Collection
    {
        $filas = $this->filasDelSitioViejo($inscripcion)
            ->concat($this->filasDelSitioNuevo($inscripcion));

        // Más nueva primero; en el mismo año, Estudio antes que Transporte.
        return $filas
            ->sortBy([
                fn (FilaDelHistorial $a, FilaDelHistorial $b) => $b->anio <=> $a->anio,
                fn (FilaDelHistorial $a, FilaDelHistorial $b) => $a->tipo === $b->tipo ? 0 : ($a->tipo === ScholarshipType::Estudio ? -1 : 1),
            ])
            ->values();
    }

    /**
     * Los años en que le aprobaron alguna beca, de menor a mayor y sin repetir ("2023, 2024, 2026").
     *
     * @param  Collection<int, FilaDelHistorial>  $filas
     * @return list<int>
     */
    public function aniosConBecaAprobada(Collection $filas): array
    {
        return $filas
            ->filter(fn (FilaDelHistorial $fila) => $fila->estado === ScholarshipStatus::Aprobada)
            ->pluck('anio')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, FilaDelHistorial>
     */
    private function filasDelSitioViejo(Inscription $inscripcion): Collection
    {
        $dni = $inscripcion->applicant->document_number;

        return ScholarshipHistory::query()
            ->where('document_number', $dni)
            ->get()
            ->map(fn (ScholarshipHistory $beca) => new FilaDelHistorial(
                anio: $beca->year,
                tipo: $beca->type,
                estado: ScholarshipStatus::Aprobada,
                carrera: $beca->career,
                anioDeCursada: $beca->career_year,
                institucion: $beca->institution,
                ciudad: $beca->establishment_city,
                boleto: $beca->ticket_price,
                url: null,
                esDelSitioViejo: true,
            ));
    }

    /**
     * Una fila por cada beca enviada en las otras convocatorias del alumno (borradores y retiradas no se muestran).
     *
     * @return Collection<int, FilaDelHistorial>
     */
    private function filasDelSitioNuevo(Inscription $inscripcion): Collection
    {
        $otras = Inscription::enviada()
            ->where('applicant_person_id', $inscripcion->applicant_person_id)
            ->whereKeyNot($inscripcion->id)
            ->with(['call', 'institution', 'scholarships.scholarship'])
            ->get();

        $filas = collect();

        foreach ($otras as $otra) {
            foreach ($otra->scholarships as $beca) {
                if (! in_array($beca->status, ScholarshipStatus::enviadas(), true)) {
                    continue;
                }

                $tipo = ScholarshipType::fromScholarship($beca->scholarship);

                $filas->push(new FilaDelHistorial(
                    anio: $otra->call->year,
                    tipo: $tipo,
                    estado: $beca->status,
                    carrera: $otra->career,
                    anioDeCursada: $otra->career_year,
                    institucion: $otra->institution?->name,
                    ciudad: $otra->establishment_city,
                    boleto: $tipo === ScholarshipType::Transporte && $otra->ticket_price !== null ? '$'.number_format((float) $otra->ticket_price, 0, ',', '.') : null,
                    url: DetalleAdminService::url($otra, $tipo),
                    esDelSitioViejo: false,
                ));
            }
        }

        return $filas;
    }
}
