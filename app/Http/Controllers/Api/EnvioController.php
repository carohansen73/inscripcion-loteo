<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\Api\Concerns\UsaInscripcionEnCurso;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Services\RevisionInscripcionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** API del paso "Revisar y enviar": qué falta y el envío de la inscripción. */
class EnvioController extends Controller
{
    use UsaInscripcionEnCurso;

    /** GET /api/inscripcion/revision · Errores: 401 sin sesión · 409 falta completar "Tus datos". */
    public function show(Request $request, RevisionInscripcionService $revision): JsonResponse
    {
        $faltantes = $revision->faltantes($this->inscripcion($request));

        return response()->json(['data' => [
            'pasos' => $faltantes,
            'completa' => collect($faltantes)->flatten()->isEmpty(),
        ]]);
    }

    /**
     * POST /api/inscripcion/enviar {acepta_pliego}
     * Pasa la inscripción a revisión y le asigna el número. Desde ahí no se puede modificar.
     *
     * Errores: 401 sin sesión · 409 sin datos, cerrada o ya enviada · 422 falta algo o no aceptó el pliego.
     */
    public function store(Request $request, RevisionInscripcionService $revision): JsonResponse
    {
        $request->validate(['acepta_pliego' => ['accepted']], ['acepta_pliego.accepted' => 'Tenés que aceptar el pliego.']);

        $id = $this->inscripcion($request)->id;

        $inscripcion = DB::transaction(function () use ($request, $revision, $id) {
            // Primero la convocatoria (para no repetir números) y después la inscripción (para no enviarla dos veces).
            Convocatoria::whereKey(Convocatoria::vigente()->id)->lockForUpdate()->first();
            $inscripcion = Inscripcion::lockForUpdate()->findOrFail($id);

            $this->controlarQueSePuedaEditar($inscripcion);

            abort_if(collect($revision->faltantes($inscripcion))->flatten()->isNotEmpty(), 422, 'Todavía falta completar algunos datos.');

            $anterior = $inscripcion->estado;

            $inscripcion->update([
                'estado' => EstadoInscripcion::EnRevision,
                // Si se vuelve a enviar después de una corrección, conserva su número.
                'numero' => $inscripcion->numero ?? Inscripcion::max('numero') + 1,
                'fecha_aceptacion_pliego' => now(),
                'fecha_envio' => now(),
            ]);

            $inscripcion->eventos()->create([
                'tipo' => 'envio',
                'desde' => $anterior->value,
                'hasta' => EstadoInscripcion::EnRevision->value,
                'visible_para_solicitante' => true,
                'actor_id' => $request->user()->id,
            ]);

            return $inscripcion;
        });

        return response()->json(['data' => ['numero' => $inscripcion->numero]]);
    }
}
