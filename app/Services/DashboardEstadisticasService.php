<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Enums\UserRole;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\User;

class DashboardEstadisticasService
{
    public function obtenerResumen(): array
    {

        $convocatoriaVigente = Convocatoria::vigente();

        $conteosInscripciones = $convocatoriaVigente
            ? Inscripcion::query()
                ->where('convocatoria_id', $convocatoriaVigente->id)
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) as borrador', [
                    EstadoInscripcion::Borrador->value,
                ])
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) as en_revision', [
                EstadoInscripcion::EnRevision->value,
            ])
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) as incompletas', [
                EstadoInscripcion::Incompleta->value,
            ])
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) as aceptadas', [
                EstadoInscripcion::Aceptada->value,
            ])
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) as rechazadas', [
                EstadoInscripcion::Rechazada->value,
            ])
            ->first()
         :null;
              $convocatoriaVigente = Convocatoria::vigente();

          return [
            'total_inscripciones' => (int) ($conteosInscripciones->total ?? 0),
            'borrador' => (int) ($conteosInscripciones->borrador ?? 0),
            'en_revision' => (int) ($conteosInscripciones->en_revision ?? 0),
            'inscripciones_incompletas' => (int) ($conteosInscripciones->incompletas ?? 0),
            'aceptadas' => (int) ($conteosInscripciones->aceptadas ?? 0),
            'rechazadas' => (int) ($conteosInscripciones->rechazadas ?? 0),
            'total_vecinos_registrados' => User::role(UserRole::Ciudadano->value)->count(),
            'convocatoria_id' => $convocatoriaVigente?->id,
            'convocatoria_vigente' => $convocatoriaVigente?->nombre,
            'convocatoria_abierta' => $convocatoriaVigente?->estaAbierta() ?? false,
            'convocatoria_apertura' => $convocatoriaVigente?->apertura,
            'convocatoria_cierre' => $convocatoriaVigente?->cierre,
            'listado_publicado' => (bool) ($convocatoriaVigente?->listado_publicado ?? false),

            ];
    }
}
