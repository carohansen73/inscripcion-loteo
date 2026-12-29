<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class AsignacionNumeroSorteoService
{
    public function asignar(Inscripcion $inscripcion, User $admin): Inscripcion
    {
        return DB::transaction(function () use ($inscripcion, $admin) {
            Convocatoria::query()
                ->whereKey($inscripcion->convocatoria_id)
                ->lockForUpdate()
                ->firstOrFail();

            $inscripcion->refresh();

            if ($inscripcion->numero_sorteo !== null) {
                return $inscripcion;
            }

            if ($inscripcion->estado !== EstadoInscripcion::Aceptada) {
                throw new LogicException('Solo se puede asignar número de sorteo a una inscripción aceptada por la oficina.');
            }

            $ultimoNumero = (int) Inscripcion::query()
                ->where('convocatoria_id', $inscripcion->convocatoria_id)
                ->max('numero_sorteo');

            $inscripcion->forceFill([
                'numero_sorteo' => $ultimoNumero + 1,
                'numero_asignado_at' => now(),
                'numero_asignado_por' => $admin->id,
            ])->save();

            return $inscripcion;
        });
    }
}
