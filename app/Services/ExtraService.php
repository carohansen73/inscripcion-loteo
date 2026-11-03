<?php

namespace App\Services;

use App\Models\Inscription;

/**
 * Paso "Extra" del formulario (Estudio): vivienda, vehículo, ocupación e ingresos del alumno.
 * Todo vive en la inscripción (`inscriptions`).
 *
 * Dónde tocar:
 *  - Qué datos se piden y cómo se validan: ExtraRequest.
 *  - Qué se guarda: este archivo.
 *  - Qué devuelve la API: ExtraResource.
 */
class ExtraService
{
    /**
     * @param  array<string, mixed>  $datos  Ya validado por ExtraRequest
     */
    public function guardar(Inscription $inscripcion, array $datos): Inscription
    {
        $inscripcion->update($datos);

        return $inscripcion->refresh();
    }
}
