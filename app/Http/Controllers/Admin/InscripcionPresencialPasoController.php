<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoInscripcion;
use App\Enums\PasoInscripcion;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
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

        $inscripcion = Inscripcion::create([
    'convocatoria_id' => $convocatoria->id,
    'solicitante_id'  => null,
    'canal'           => 'presencial',
    'estado'          => 'incompleta',
]);

        $primerPaso = PasoInscripcion::cases()[0];

       return redirect()->route('admin.inscripciones.presencial.pasos', [$inscripcion, $primerPaso]);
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
            'paso' => $paso,
            'pasos' => PasoInscripcion::cases(),
        ]);
    }

    public function update(Request $request, Inscripcion $inscripcion, PasoInscripcion $paso): RedirectResponse
    {
        DB::transaction(function () use ($request, $inscripcion) {
            // 1. Guardar datos del solicitante (solo si vinieron en este paso)
            if ($request->filled('dni') || $request->filled('nombre')) {
                $datosSolicitante = $request->only([
                    'dni', 'cuil', 'nombre', 'apellido',
                    'fecha_nacimiento', 'nacionalidad', 'estado_civil',
                    'telefono', 'email', 'calle', 'numero', 'piso',
                    'departamento', 'localidad',
                ]);

                if ($inscripcion->solicitante) {
                    $inscripcion->solicitante->update($datosSolicitante);
                } else {
                    $inscripcion->solicitante()->create($datosSolicitante);
                }
            }

            // 2. Guardar observaciones si vinieron
            if ($request->has('mensaje_oficina')) {
                $inscripcion->update([
                    'mensaje_oficina' => $request->input('mensaje_oficina'),
                ]);
            }

            // 3. Guardar documentos adjuntos de forma incremental (sin borrar los anteriores)
            foreach ($request->file('documentos', []) as $tipoDocumentoId => $archivo) {
                if (! $archivo) {
                    continue;
                }

                $ruta = $archivo->store("inscripciones/{$inscripcion->id}", 'local');

                $inscripcion->documentos()->updateOrCreate(
                    ['tipo_documento_id' => $tipoDocumentoId],
                    [
                        'disco' => 'local',
                        'ruta' => $ruta,
                        'nombre_original' => $archivo->getClientOriginalName(),
                        'tamano_kb' => (int) ceil($archivo->getSize() / 1024),
                    ]
                );
            }
        });

        // Si tocó "Guardar y seguir" vamos al siguiente paso; si tocó "Guardar borrador", queda en el mismo
        if ($request->input('accion') === 'continuar' && $paso->siguiente()) {
            return redirect()
                ->route('admin.inscripciones.presencial.paso', [$inscripcion, $paso->siguiente()])
                ->with('status', 'Paso guardado. Podés continuar o retomar más tarde.');
        }

        return back()->with('status', 'Borrador guardado correctamente.');
    }
}
