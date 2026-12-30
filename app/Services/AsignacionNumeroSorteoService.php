<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Models\Auditoria;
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

            $asignados = Inscripcion::query()
                ->where('convocatoria_id', $inscripcion->convocatoria_id)
                ->whereNotNull('numero_sorteo')
                ->orderBy('numero_sorteo')
                ->pluck('numero_sorteo')
                ->all();

            $siguiente = 1;
            foreach ($asignados as $numero) {
                if ((int) $numero === $siguiente) {
                    $siguiente++;
                } elseif ((int) $numero > $siguiente) {
                    break;
                }
            }

            $inscripcion->forceFill([
                'numero_sorteo' => $siguiente,
                'numero_asignado_at' => now(),
                'numero_asignado_por' => $admin->id,
            ])->save();

            Auditoria::create([
                'actor_id' => $admin->id, 'evento' => 'numero_asignado',
                'sujeto_tipo' => 'inscripcion', 'sujeto_id' => $inscripcion->id, 'datos' => ['numero' => $siguiente],
            ]);

            return $inscripcion;
        });
    }
}
