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
 * Dónde tocar: qué estados se cuentan, en el Enum `ScholarshipStatus::enviadas()`.
 */
class ResumenAdminService
{
    /**
     * @return array{convocatoria: ?Call, becas: list<array{nombre: string, total: int, estados: list<array{etiqueta: string, tono: string, cantidad: int}>, corregidas: int, ruta: ?string}>}
     */
    public function inicio(): array
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return ['convocatoria' => null, 'becas' => []];
        }

        $cantidades = InscriptionScholarship::query()
            ->whereHas('inscription', fn ($consulta) => $consulta->where('call_id', $convocatoria->id))
            ->whereIn('status', array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas()))
            ->selectRaw('scholarship_id, status, count(*) as cantidad')
            ->groupBy('scholarship_id', 'status')
            ->get()
            ->groupBy('scholarship_id');

        // Las que el alumno corrigió y están esperando que alguien las vuelva a revisar.
        $corregidas = InscriptionScholarship::query()
            ->whereHas('inscription', fn ($consulta) => $consulta->where('call_id', $convocatoria->id))
            ->where('status', ScholarshipStatus::EnRevision)
            ->whereNotNull('corrected_at')
            ->selectRaw('scholarship_id, count(*) as cantidad')
            ->groupBy('scholarship_id')
            ->pluck('cantidad', 'scholarship_id');

        $becas = Scholarship::query()->orderBy('sort')->get()->map(function (Scholarship $beca) use ($cantidades, $corregidas) {
            $deEstaBeca = $cantidades->get($beca->id, collect());

            $estados = array_map(fn (ScholarshipStatus $estado) => [
                'etiqueta' => $estado->label(),
                'tono' => $estado->tone(),
                'cantidad' => (int) $deEstaBeca->firstWhere('status', $estado)?->cantidad,
            ], ScholarshipStatus::enviadas());

            return [
                'nombre' => $beca->name,
                'total' => array_sum(array_column($estados, 'cantidad')),
                'estados' => $estados,
                'corregidas' => (int) $corregidas->get($beca->id, 0),
                // El listado de esa beca (para el enlace "corregidas"); null si es una beca sin listado.
                'ruta' => match ($beca->code) {
                    'study' => 'admin.inscripciones.estudio',
                    'transport' => 'admin.inscripciones.transporte',
                    default => null,
                },
            ];
        })->all();

        return ['convocatoria' => $convocatoria, 'becas' => $becas];
    }
}
