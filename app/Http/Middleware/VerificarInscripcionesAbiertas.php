<?php

namespace App\Http\Middleware;

use App\Models\Convocatoria;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarInscripcionesAbiertas
{
    public function handle(Request $request, Closure $next): Response
    {
        $convocatoria = Convocatoria::vigente();

        if (! $convocatoria || ! $convocatoria->estaAbierta()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Las inscripciones web se encuentran cerradas en este momento.',
                ], 403);
            }

            return redirect()
                ->route('panel')
                ->with('status', 'Las inscripciones web se encuentran cerradas en este momento.');
        }

        return $next($request);
    }
}
