<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ListadoPublicacionController extends Controller
{
   public function __invoke(Request $request, Convocatoria $convocatoria): RedirectResponse
    {
        $publicar = $request->boolean('publicar');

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

    /** Solo aceptadas (punto 9 del pliego). Falta la ruta y la vista: no está definido dónde va la página. */
    public function publico(): View
    {
        $convocatoria = Convocatoria::vigente();
        $publicado = (bool) $convocatoria?->listado_publicado;

        $inscripciones = ($convocatoria && $publicado)
            ? Inscripcion::query()
                ->with('solicitante:id,nombre,apellido,dni')
                ->where('convocatoria_id', $convocatoria->id)
                ->where('estado', EstadoInscripcion::Aceptada)
                ->orderBy('id')
                ->get()
            : collect();

        return view('listado-publico', [
            'convocatoria' => $convocatoria,
            'publicado' => $publicado,
            'inscripciones' => $inscripciones,
        ]);
    }
}
