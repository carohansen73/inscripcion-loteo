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

        $convocatoria->update([
            'listado_publicado' => $publicar,
            'listado_publicado_at' => $publicar ? now() : null,
        ]);

        return back()->with(
            'status',
            $publicar
                ? 'Listado de inscripciones publicado.'
                : 'Listado de inscripciones ocultado del sitio público.'
        );
    }

    public function publico(): View
    {
        $convocatoria = Convocatoria::vigente();
        $publicado = (bool) $convocatoria?->listado_publicado;

        $inscripciones = ($convocatoria && $publicado)
            ? Inscripcion::query()
                ->with('solicitante:id,nombre,apellido,dni')
                ->where('convocatoria_id', $convocatoria->id)
                ->where('estado', EstadoInscripcion::Aceptada->value)
                ->whereNotNull('numero_sorteo')
                ->orderBy('numero_sorteo')
                ->get()
            : collect();

        return view('listado-publico', [
            'convocatoria' => $convocatoria,
            'publicado' => $publicado,
            'inscripciones' => $inscripciones,
        ]);
    }
}
