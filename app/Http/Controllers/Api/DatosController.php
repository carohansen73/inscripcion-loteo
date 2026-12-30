<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DatosRequest;
use App\Models\Convocatoria;
use App\Models\Persona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API del paso "Tus datos": leer y guardar los datos de quien se inscribe. */
class DatosController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $persona = $request->user()->persona;

        abort_if($persona === null, 404);

        return $this->respuesta($persona);
    }

    public function update(DatosRequest $request): JsonResponse
    {
        $persona = $request->user()->persona;
        $convocatoria = Convocatoria::vigente();

        // 409: los datos pueden estar bien, pero en este momento no se puede guardar.
        abort_if(! $convocatoria?->estaAbierta(), 409, 'La inscripción no está abierta en este momento.');

        $inscripcion = $persona->inscripciones()->where('convocatoria_id', $convocatoria->id)->first();

        abort_if($inscripcion && ! $inscripcion->estado->admiteCambios(), 409, 'Tu inscripción ya fue enviada y no se puede modificar.');

        $persona->update($request->validated());

        // La primera vez que guarda se crea la inscripción en borrador.
        if (! $inscripcion) {
            $persona->inscripciones()->create(['convocatoria_id' => $convocatoria->id]);
        }

        // Puede que un familiar ya la haya cargado en su grupo.
        $persona->marcarSiEstaRepetida();

        return $this->respuesta($persona);
    }

    /** Las claves son los mismos `name` que tienen los campos del formulario. */
    private function respuesta(Persona $persona): JsonResponse
    {
        $datos = $persona->only([
            'dni', 'cuil', 'nombre', 'apellido', 'nacionalidad', 'estado_civil',
            'telefono', 'email', 'calle', 'numero', 'piso', 'departamento', 'localidad',
        ]);

        // El <input type="date"> necesita el formato año-mes-día.
        $datos['fecha_nacimiento'] = $persona->fecha_nacimiento?->format('Y-m-d');

        return response()->json(['data' => $datos]);
    }
}
