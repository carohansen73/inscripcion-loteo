<?php

namespace App\Support;

use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;

/**
 * Una línea del historial de becas de un alumno, venga de donde venga (del sitio viejo o de una inscripción del sitio
 * nuevo). La pantalla de detalle recorre estas filas sin saber de dónde salieron.
 *
 * Dónde tocar: qué datos tiene una fila, acá; de dónde se llena cada uno, en `HistorialDelAlumnoService`; cómo se ve,
 * en resources/views/admin/inscripciones/show.blade.php (sección "Historial de becas").
 */
final class FilaDelHistorial
{
    public function __construct(
        /** Año en que se cobra la beca (el de la convocatoria). */
        public readonly int $anio,
        public readonly ScholarshipType $tipo,
        public readonly ScholarshipStatus $estado,
        public readonly ?string $carrera,
        public readonly ?string $anioDeCursada,
        public readonly ?string $institucion,
        public readonly ?string $ciudad,
        /** Solo Transporte. Texto libre en el sitio viejo ("$8.000", "33000 ida y vuelta"). */
        public readonly ?string $boleto,
        /** Dirección del detalle de esa inscripción; las filas del sitio viejo no tienen. */
        public readonly ?string $url,
        public readonly bool $esDelSitioViejo,
    ) {}
}
