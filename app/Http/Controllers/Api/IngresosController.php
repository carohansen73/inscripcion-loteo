<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\UsaInscripcionEnCurso;
use App\Http\Controllers\Controller;
use App\Http\Requests\IngresosRequest;
use App\Models\Inscripcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** API del paso "Ingresos": los ingresos de quien se inscribe. */
class IngresosController extends Controller
{
    use UsaInscripcionEnCurso;

    /**
     * GET /api/inscripcion/ingresos
     * Devuelve los ingresos guardados.
     *
     * Errores: 401 sin sesión · 409 falta completar "Tus datos".
     */
    public function show(Request $request): JsonResponse
    {
        return $this->respuesta($this->inscripcion($request));
    }

    /**
     * PUT /api/inscripcion/ingresos
     * Reemplaza los ingresos por la lista que llega.
     *
     * Errores: 401 sin sesión · 409 sin datos, cerrada o ya enviada · 422 datos inválidos.
     */
    public function update(IngresosRequest $request): JsonResponse
    {
        $inscripcion = $this->inscripcion($request);
        $this->controlarQueSePuedaEditar($inscripcion);

        DB::transaction(function () use ($request, $inscripcion) {
            // Solo los propios: los de los integrantes se guardan en "Grupo familiar".
            $inscripcion->ingresos()->where('persona_id', $inscripcion->solicitante_id)->delete();

            foreach ($request->validated('ingresos') as $ingreso) {
                $inscripcion->ingresos()->create(['persona_id' => $inscripcion->solicitante_id] + $ingreso);
            }
        });

        return $this->respuesta($inscripcion);
    }

    private function respuesta(Inscripcion $inscripcion): JsonResponse
    {
        $ingresos = $inscripcion->ingresos()->where('persona_id', $inscripcion->solicitante_id)->orderBy('id')->get();

        return response()->json(['data' => $ingresos->map->paraFormulario()]);
    }
}
