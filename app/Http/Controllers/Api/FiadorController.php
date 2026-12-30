<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\UsaInscripcionEnCurso;
use App\Http\Controllers\Controller;
use App\Http\Requests\FiadorRequest;
use App\Models\Inscripcion;
use App\Models\Persona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** API del paso "Fiador": leer y guardar los datos y los ingresos del fiador. */
class FiadorController extends Controller
{
    use UsaInscripcionEnCurso;

    /**
     * GET /api/inscripcion/fiador
     * Devuelve el fiador guardado, o null si todavía no hay.
     *
     * Errores: 401 sin sesión · 409 falta completar "Tus datos".
     */
    public function show(Request $request): JsonResponse
    {
        return $this->respuesta($this->inscripcion($request));
    }

    /**
     * PUT /api/inscripcion/fiador
     * Guarda el fiador y reemplaza sus ingresos. Si se cambia de persona, borra lo de la anterior.
     *
     * Errores: 401 sin sesión · 409 sin datos, cerrada o ya enviada · 422 datos inválidos.
     */
    public function update(FiadorRequest $request): JsonResponse
    {
        $inscripcion = $this->inscripcion($request);
        $this->controlarQueSePuedaEditar($inscripcion);

        DB::transaction(function () use ($request, $inscripcion) {
            $datos = $request->validated();
            $anterior = $inscripcion->garante;

            $fiador = Persona::guardarDeFamiliar($datos, $inscripcion->id);
            $inscripcion->update(['garante_id' => $fiador->id]);

            if ($anterior && $anterior->id !== $fiador->id) {
                $inscripcion->borrarDatosDe($anterior);
            }

            $fiador->marcarSiEstaRepetida();

            $inscripcion->ingresos()->where('persona_id', $fiador->id)->delete();

            foreach ($datos['ingresos'] as $ingreso) {
                $inscripcion->ingresos()->create(['persona_id' => $fiador->id] + $ingreso);
            }
        });

        return $this->respuesta($inscripcion->refresh());
    }

    private function respuesta(Inscripcion $inscripcion): JsonResponse
    {
        $fiador = $inscripcion->garante;

        if (! $fiador) {
            return response()->json(['data' => null]);
        }

        $datos = $fiador->only([
            'dni', 'cuil', 'nombre', 'apellido', 'nacionalidad', 'estado_civil',
            'telefono', 'email', 'calle', 'numero', 'piso', 'departamento', 'localidad',
        ]);
        $datos['fecha_nacimiento'] = $fiador->fecha_nacimiento?->format('Y-m-d');
        $datos['ingresos'] = $inscripcion->ingresos()->where('persona_id', $fiador->id)->orderBy('id')->get()->map->paraFormulario();

        return response()->json(['data' => $datos]);
    }
}
