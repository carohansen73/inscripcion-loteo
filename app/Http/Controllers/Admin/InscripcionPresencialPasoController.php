<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\PasoInscripcion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PasoInscripcionRequest;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Services\AvisosPorMailService;
use App\Services\CargaInscripcionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** El formulario por pasos, usado por la oficina: carga presencial y edición de cualquier inscripción (web o presencial). */
class InscripcionPresencialPasoController extends Controller
{
    /** Empieza una inscripción, o retoma la que haya. Con `?persona=ID` la inicia para alguien ya cargado. */
    public function crear(Request $request): RedirectResponse
    {
        $convocatoria = Convocatoria::vigente();
        abort_unless($convocatoria, 422, 'No hay una convocatoria vigente.');

        $persona = $request->filled('persona') ? Persona::findOrFail($request->integer('persona')) : null;
        $nueva = ['canal' => CanalInscripcion::Presencial, 'estado' => EstadoInscripcion::Incompleta, 'cargada_por' => $request->user()->id];

        // Sin persona se retoma el borrador vacío propio: el de otra persona de la oficina puede estar en uso.
        $inscripcion = $persona
            ? Inscripcion::firstOrCreate(['convocatoria_id' => $convocatoria->id, 'solicitante_id' => $persona->id], $nueva)
            : Inscripcion::firstOrCreate(['convocatoria_id' => $convocatoria->id, 'solicitante_id' => null] + $nueva);

        return redirect()->route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::Datos]);
    }

    public function show(Inscripcion $inscripcion, PasoInscripcion $paso, CargaInscripcionService $carga): View|RedirectResponse
    {
        if ($this->faltaSolicitante($inscripcion, $paso)) {
            return $this->volverADatos($inscripcion);
        }

        $inscripcion->load(['solicitante', 'garante', 'integrantes.persona', 'ingresos', 'documentos.tipo']);

        return view('admin.inscripciones.presencial.pasos', [
            'inscripcion' => $inscripcion,
            'paso' => $paso,
            'pendientes' => $paso === PasoInscripcion::Revisar ? $carga->pendientes($inscripcion) : [],
        ]);
    }

    public function update(PasoInscripcionRequest $request, Inscripcion $inscripcion, PasoInscripcion $paso, CargaInscripcionService $carga, AvisosPorMailService $avisos): RedirectResponse
    {
        if ($this->faltaSolicitante($inscripcion, $paso)) {
            return $this->volverADatos($inscripcion);
        }

        $accion = $request->input('accion');

        if ($accion === 'registrar') {
            $solicitante = $inscripcion->solicitante;

            if (! $inscripcion->estado->admiteCambios()) {
                return back()->with('error', 'Esta inscripción ya está registrada.');
            }

            if (blank($solicitante->nombre) || blank($solicitante->apellido)) {
                return back()->with('error', 'Para registrarla hacen falta el nombre y el apellido del solicitante.');
            }
        }

        [$estadoAnterior, $mensajeAnterior] = [$inscripcion->estado, $inscripcion->mensaje_oficina];

        $carga->guardar($inscripcion, $paso, $request);

        Auditoria::create([
            'actor_id' => $request->user()->id, 'evento' => $accion === 'registrar' ? 'inscripcion_registrada' : 'inscripcion_editada',
            'sujeto_tipo' => 'inscripcion', 'sujeto_id' => $inscripcion->id, 'datos' => ['paso' => $paso->value],
        ]);

        // Mientras se está cargando una presencial todavía no hay nada que avisarle a la persona.
        $avisado = $inscripcion->fecha_envio || $inscripcion->canal === CanalInscripcion::Web
            ? $avisos->inscripcionActualizada($inscripcion, $estadoAnterior, $mensajeAnterior)
            : '';

        if ($accion === 'registrar') {
            return redirect()->route('admin.inscripciones.show', $inscripcion)
                ->with('status', 'Inscripción registrada. Quedó en revisión.'.$avisado);
        }

        if ($accion === 'continuar' && $paso->siguiente()) {
            return redirect()
                ->route('admin.inscripciones.presencial.paso', [$inscripcion, $paso->siguiente()])
                ->with('status', 'Paso guardado. Podés continuar o retomar más tarde.'.$avisado);
        }

        return back()->with('status', ($request->quitaFiador() ? 'Se quitó el fiador.' : 'Cambios guardados.').$avisado);
    }

    private function faltaSolicitante(Inscripcion $inscripcion, PasoInscripcion $paso): bool
    {
        return $inscripcion->solicitante_id === null && $paso !== PasoInscripcion::Datos;
    }

    private function volverADatos(Inscripcion $inscripcion): RedirectResponse
    {
        return redirect()->route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::Datos])
            ->with('error', 'Primero cargá los datos del solicitante (al menos el DNI).');
    }
}
