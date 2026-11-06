<?php

namespace App\Services;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;

/**
 * Los números de la pantalla de inicio del panel de administración: cuántas becas pedidas hay
 * por estado en la convocatoria actual. Los borradores y las retiradas no se cuentan: los
 * administradores trabajan solo con lo que ya se envió.
 *
 * Dónde tocar: para contar otros estados, cambiar `ESTADOS_VISIBLES`.
 */
class ResumenAdminService
{
    /** @var list<ScholarshipStatus> */
    private const ESTADOS_VISIBLES = [
        ScholarshipStatus::EnRevision,
        ScholarshipStatus::Incompleta,
        ScholarshipStatus::Aprobada,
        ScholarshipStatus::Rechazada,
    ];

    /**
     * @return array{convocatoria: ?Call, becas: list<array{nombre: string, total: int, estados: list<array{etiqueta: string, tono: string, cantidad: int}>}>}
     */
    public function inicio(): array
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return ['convocatoria' => null, 'becas' => []];
        }

        $cantidades = InscriptionScholarship::query()
            ->whereHas('inscription', fn ($consulta) => $consulta->where('call_id', $convocatoria->id))
            ->whereIn('status', array_map(fn (ScholarshipStatus $estado) => $estado->value, self::ESTADOS_VISIBLES))
            ->selectRaw('scholarship_id, status, count(*) as cantidad')
            ->groupBy('scholarship_id', 'status')
            ->get()
            ->groupBy('scholarship_id');

        $becas = Scholarship::query()->orderBy('sort')->get()->map(function (Scholarship $beca) use ($cantidades) {
            $deEstaBeca = $cantidades->get($beca->id, collect());

            $estados = array_map(fn (ScholarshipStatus $estado) => [
                'etiqueta' => $estado->label(),
                'tono' => $estado->tone(),
                'cantidad' => (int) $deEstaBeca->firstWhere('status', $estado)?->cantidad,
            ], self::ESTADOS_VISIBLES);

            return [
                'nombre' => $beca->name,
                'total' => array_sum(array_column($estados, 'cantidad')),
                'estados' => $estados,
            ];
        })->all();

        return ['convocatoria' => $convocatoria, 'becas' => $becas];
    }
}
