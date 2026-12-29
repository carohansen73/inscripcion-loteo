<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrupoFamiliarRequest;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** API del paso "Grupo familiar": leer y guardar la lista de integrantes. */
class GrupoFamiliarController extends Controller
{
    /** Datos de la persona que se cargan en cada integrante. */
    private const CAMPOS_PERSONA = [
        'dni', 'cuil', 'nombre', 'apellido', 'fecha_nacimiento', 'nacionalidad', 'estado_civil', 'telefono', 'email',
    ];

    /**
     * GET /api/inscripcion/grupo-familiar
     * Devuelve los integrantes guardados.
     *
     * Errores: 401 sin sesión · 409 falta completar "Tus datos".
     */
    public function show(Request $request): JsonResponse
    {
        return $this->respuesta($this->inscripcion($request));
    }

    /**
     * PUT /api/inscripcion/grupo-familiar
     * Guarda la lista completa: agrega, actualiza y quita.
     *
     * Errores: 401 sin sesión · 409 sin datos, cerrada o ya enviada · 422 datos inválidos.
     */
    public function update(GrupoFamiliarRequest $request): JsonResponse
    {
        $inscripcion = $this->inscripcion($request);

        abort_if(! $inscripcion->convocatoria->estaAbierta(), 409, 'La inscripción no está abierta en este momento.');
        abort_if(! $inscripcion->estado->admiteCambios(), 409, 'Tu inscripción ya fue enviada y no se puede modificar.');

        DB::transaction(function () use ($request, $inscripcion) {
            $enLaLista = [];

            foreach ($request->validated('integrantes') as $datos) {
                $persona = $this->guardarPersona($datos, $inscripcion);
                $enLaLista[] = $persona->id;

                $inscripcion->integrantes()->updateOrCreate(
                    ['persona_id' => $persona->id],
                    ['vinculo' => $datos['vinculo'], 'aporta_ingresos' => $datos['aporta_ingresos']],
                );

                $persona->marcarSiEstaRepetida();

                // Se reemplazan todos sus ingresos por los que llegaron.
                $inscripcion->ingresos()->where('persona_id', $persona->id)->delete();

                foreach ($datos['ingresos'] ?? [] as $ingreso) {
                    $inscripcion->ingresos()->create(['persona_id' => $persona->id] + $ingreso);
                }
            }

            $this->quitarLosQueNoEstan($inscripcion, $enLaLista);
        });

        return $this->respuesta($inscripcion);
    }

    /** Quita a los que ya no están en la lista, con sus ingresos y archivos. */
    private function quitarLosQueNoEstan(Inscripcion $inscripcion, array $enLaLista): void
    {
        $quitados = $inscripcion->integrantes()->with('persona')->whereNotIn('persona_id', $enLaLista)->get();

        foreach ($quitados as $integrante) {
            $inscripcion->ingresos()->where('persona_id', $integrante->persona_id)->delete();

            foreach ($inscripcion->documentos()->withTrashed()->where('persona_id', $integrante->persona_id)->get() as $documento) {
                Storage::disk($documento->disco)->delete($documento->ruta);
                $documento->forceDelete();
            }

            $integrante->delete();
            $integrante->persona->borrarSiQuedoSuelta();
        }
    }

    /** Crea o actualiza la persona. Si ya tiene cuenta o figura en otra inscripción NO se pisan sus datos. */
    private function guardarPersona(array $datos, Inscripcion $inscripcion): Persona
    {
        $persona = Persona::firstOrNew(['dni' => $datos['dni']]);

        if (! $persona->exists || ! $persona->esAjena($inscripcion->id)) {
            $persona->fill(array_intersect_key($datos, array_flip(self::CAMPOS_PERSONA)))->save();
        }

        return $persona;
    }

    /** La inscripción en curso. Se crea al guardar "Tus datos". */
    private function inscripcion(Request $request): Inscripcion
    {
        $inscripcion = $request->user()->persona?->inscripciones()
            ->where('convocatoria_id', Convocatoria::vigente()?->id)
            ->first();

        abort_if($inscripcion === null, 409, 'Primero completá y guardá el paso "Tus datos".');

        return $inscripcion;
    }

    private function respuesta(Inscripcion $inscripcion): JsonResponse
    {
        $ingresos = $inscripcion->ingresos()->orderBy('id')->get()->groupBy('persona_id');

        $integrantes = $inscripcion->integrantes()->with('persona')->orderBy('id')->get()->map(function ($integrante) use ($ingresos) {
            $datos = $integrante->persona->only(self::CAMPOS_PERSONA);
            $datos['fecha_nacimiento'] = $integrante->persona->fecha_nacimiento?->format('Y-m-d');

            return $datos + [
                'vinculo' => $integrante->vinculo->value,
                'aporta_ingresos' => $integrante->aporta_ingresos,
                'ingresos' => $ingresos->get($integrante->persona_id, collect())->map(fn ($ingreso) => [
                    'tipo' => $ingreso->tipo->value,
                    // Con coma decimal, como se escribe en el formulario.
                    'monto_mensual' => str_replace(',00', '', number_format((float) $ingreso->monto_mensual, 2, ',', '')),
                    'antiguedad_meses' => $ingreso->antiguedad_meses,
                ])->values(),
            ];
        });

        return response()->json(['data' => $integrantes]);
    }
}
