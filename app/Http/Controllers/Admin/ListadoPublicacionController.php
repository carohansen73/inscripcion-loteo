<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ListadoPublicacionController extends Controller
{
   public function __invoke(Request $request, Convocatoria $convocatoria): RedirectResponse
    {
        $publicar = $request->boolean('publicar');

        Auditoria::create([
            'actor_id' => $request->user()->id, 'evento' => $publicar ? 'listado_publicado' : 'listado_ocultado',
            'sujeto_tipo' => 'convocatoria', 'sujeto_id' => $convocatoria->id,
        ]);

        if (! $publicar) {
            $convocatoria->update([
                'listado_publicado' => false,
                'listado_publicado_at' => null,
            ]);

            return back()->with('status', 'Listado de inscripciones ocultado del sitio público.');
        }

        $convocatoria->update([
            'listado_publicado' => true,
            'listado_publicado_at' => now(),
        ]);

        return back()->with('status', 'Listado de aprobados publicado.');
    }

    /** El mismo listado en PDF, para que la oficina lo publique en redes y prensa. */
    public function descargar(Request $request, Convocatoria $convocatoria): Response
    {
        $inscripciones = $this->aprobadas($convocatoria);

        if ($inscripciones->isEmpty()) {
            return back()->with('error', 'Todavía no hay inscripciones aceptadas para descargar.');
        }

        $pdf = Pdf::loadView('admin.inscripciones.aprobados-pdf', compact('convocatoria', 'inscripciones'))
            ->setPaper('a4')
            ->download('listado-aprobados-'.now()->format('Y-m-d').'.pdf');

        Auditoria::create([
            'actor_id' => $request->user()->id, 'evento' => 'listado_aprobados_descargado',
            'sujeto_tipo' => 'convocatoria', 'sujeto_id' => $convocatoria->id, 'datos' => ['cantidad' => $inscripciones->count()],
        ]);

        return $pdf;
    }

    private function aprobadas(Convocatoria $convocatoria): Collection
    {
        return Inscripcion::query()
            ->with('solicitante:id,nombre,apellido,dni')
            ->where('convocatoria_id', $convocatoria->id)
            ->where('estado', EstadoInscripcion::Aceptada)
            ->orderBy('id')
            ->get();
    }

    /** Solo aceptadas (punto 9 del pliego). Falta la ruta y la vista: no está definido dónde va la página. */
    public function publico(): View
    {
        $convocatoria = Convocatoria::vigente();
        $publicado = (bool) $convocatoria?->listado_publicado;

        $inscripciones = ($convocatoria && $publicado)
            ? $this->aprobadas($convocatoria)
            : collect();

        return view('listado-publico', [
            'convocatoria' => $convocatoria,
            'publicado' => $publicado,
            'inscripciones' => $inscripciones,
        ]);
    }
}
