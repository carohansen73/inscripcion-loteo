<?php

namespace App\Http\Controllers\Admin;
use App\Enums\EstadoInscripcion;
use App\Enums\PasoInscripcion;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InscripcionPresencialPasoController extends Controller
{
   public function crear(): RedirectResponse
    {
        $convocatoria = Convocatoria::vigente();
        abort_unless($convocatoria, 422, 'No hay una convocatoria vigente.');

        $inscripcion = Inscripcion::firstOrCreate(
            [
                'convocatoria_id' => $convocatoria->id,
                'canal'           => 'presencial',
                'estado'          => 'incompleta',
                'solicitante_id'  => null,
            ],
            [
                'cargada_por' => auth()->id(),
            ]
        );

        $primerPaso = PasoInscripcion::cases()[0];

        return redirect()->route('admin.inscripciones.presencial.paso', [$inscripcion, $primerPaso]);
    }

    public function show(Inscripcion $inscripcion, PasoInscripcion $paso): View
    {
        $inscripcion->load([
            'solicitante',
            'garante',
            'integrantes',
            'ingresos',
            'documentos',
        ]);

        return view('admin.inscripciones.presencial.pasos', [
            'inscripcion' => $inscripcion,
            'paso'        => $paso,
            'pasos'       => PasoInscripcion::cases(),
        ]);
    }

    public function update(Request $request, Inscripcion $inscripcion, PasoInscripcion $paso): RedirectResponse
    {
        $avisoPersona = null;

        DB::transaction(function () use ($request, $inscripcion, &$avisoPersona) {
            $camposPersona = [
                'dni', 'cuil', 'nombre', 'apellido',
                'fecha_nacimiento', 'nacionalidad', 'estado_civil',
                'telefono', 'email', 'calle', 'numero', 'piso',
                'departamento', 'localidad',
            ];

            $datosSolicitante = collect($request->only($camposPersona))
                ->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)
                ->all();

            $hayAlgoDePersona = collect($datosSolicitante)
                ->filter(fn ($v) => ! is_null($v))
                ->isNotEmpty();

            if ($hayAlgoDePersona) {
                if ($inscripcion->solicitante) {
                    $inscripcion->solicitante->update($datosSolicitante);
                } elseif (! empty($datosSolicitante['dni'])) {
                    $persona = Persona::create($datosSolicitante);
                    $inscripcion->update(['solicitante_id' => $persona->id]);
                } else {
                    $avisoPersona = 'Se guardaron las observaciones, pero para crear el solicitante necesitás cargar al menos el DNI.';
                }
            }

            if ($request->has('mensaje_oficina')) {
                $mensaje = $request->input('mensaje_oficina');
                $inscripcion->update([
                    'mensaje_oficina' => is_string($mensaje) && trim($mensaje) === '' ? null : $mensaje,
                ]);
            }

            foreach ($request->file('documentos', []) as $tipoDocumentoId => $archivo) {
                if (! $archivo) {
                    continue;
                }

                $ruta = $archivo->store("inscripciones/{$inscripcion->id}", 'local');

                $inscripcion->documentos()->updateOrCreate(
                    ['tipo_documento_id' => $tipoDocumentoId],
                    [
                        'disco'           => 'local',
                        'ruta'            => $ruta,
                        'nombre_original' => $archivo->getClientOriginalName(),
                        'tamano_kb'       => (int) ceil($archivo->getSize() / 1024),
                    ]
                );
            }
        });

        $mensajeFlash = $avisoPersona ?? 'Borrador guardado correctamente.';
        $tipoFlash    = $avisoPersona ? 'error' : 'status';

        if ($request->input('accion') === 'continuar' && $paso->siguiente()) {
            return redirect()
                ->route('admin.inscripciones.presencial.paso', [$inscripcion, $paso->siguiente()])
                ->with($tipoFlash, $avisoPersona ?? 'Paso guardado. Podés continuar o retomar más tarde.');
        }

        return back()->with($tipoFlash, $mensajeFlash);
    }
}
