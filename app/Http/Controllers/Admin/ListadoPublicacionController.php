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
                'listado_estados' => null,
            ]);

            return back()->with('status', 'Listado de inscripciones ocultado del sitio público.');
        }

        $datos = $request->validate([
            'estados' => ['required', 'array', 'min:1'],
            'estados.*' => ['string', Rule::enum(EstadoInscripcion::class)],
        ], [
            'estados.required' => 'Seleccioná al menos un estado para publicar.',
            'estados.min' => 'Seleccioná al menos un estado para publicar.',
        ]);

        $convocatoria->update([
            'listado_publicado' => true,
            'listado_publicado_at' => now(),
            'listado_estados' => array_values(array_unique($datos['estados'])),
        ]);

        return back()->with('status', 'Listado de inscripciones publicado con los estados seleccionados.');
    }

   public function publico(): View
    {
        $convocatoria = Convocatoria::vigente();
        $publicado = (bool) $convocatoria?->listado_publicado;

        $estadosPublicados = $convocatoria?->listado_estados;
        if (! is_array($estadosPublicados) || count($estadosPublicados) === 0) {
            $estadosPublicados = [EstadoInscripcion::Aceptada->value];
        }

        $soloAceptadas = $estadosPublicados === [EstadoInscripcion::Aceptada->value];

        $inscripciones = ($convocatoria && $publicado)
            ? Inscripcion::query()
                ->with('solicitante:id,nombre,apellido,dni')
                ->where('convocatoria_id', $convocatoria->id)
                ->whereIn('estado', $estadosPublicados)
                ->when($soloAceptadas, fn ($q) => $q->whereNotNull('numero_sorteo'))
                ->orderByRaw('numero_sorteo IS NULL, numero_sorteo ASC, id ASC')
                ->get()
            : collect();

        return view('listado-publico', [
            'convocatoria' => $convocatoria,
            'publicado' => $publicado,
            'inscripciones' => $inscripciones,
            'estadosPublicados' => $estadosPublicados,
        ]);
    }
}
