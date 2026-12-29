<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Convocatoria;
use App\Models\Inscripcion;
use Illuminate\Http\Request;

/** Lo que comparten los pasos que van después de "Tus datos". */
trait UsaInscripcionEnCurso
{
    /** La inscripción en curso. Se crea al guardar "Tus datos". */
    private function inscripcion(Request $request): Inscripcion
    {
        $inscripcion = $request->user()->persona?->inscripciones()
            ->where('convocatoria_id', Convocatoria::vigente()?->id)
            ->first();

        abort_if($inscripcion === null, 409, 'Primero completá y guardá el paso "Tus datos".');

        return $inscripcion;
    }

    /** Corta si ya no se puede guardar. */
    private function controlarQueSePuedaEditar(Inscripcion $inscripcion): void
    {
        abort_if(! $inscripcion->convocatoria->estaAbierta(), 409, 'La inscripción no está abierta en este momento.');
        abort_if(! $inscripcion->estado->admiteCambios(), 409, 'Tu inscripción ya fue enviada y no se puede modificar.');
    }
}
