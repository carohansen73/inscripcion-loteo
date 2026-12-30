<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Services\AvisosPorMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConvocatoriaEstadoController extends Controller
{
    public function __invoke(Request $request, Convocatoria $convocatoria, AvisosPorMailService $avisos): RedirectResponse
    {
        $datos = $request->validate([
            'habilitar' => ['required', 'boolean'],
            'cierre' => ['nullable', 'date', 'after:now'],
        ]);

        $estabaAbierta = $convocatoria->estaAbierta();

        if (! $datos['habilitar']) {
            $convocatoria->update(['cerrada_manualmente' => true]);

            return back()->with('status', 'Inscripciones cerradas en la web.'.$avisos->convocatoriaCambiada($convocatoria, $estabaAbierta, $request->user()));
        }

        $nuevoCierre = isset($datos['cierre']) ? $datos['cierre'] : $convocatoria->cierre;

        if (now()->greaterThan($nuevoCierre)) {
            return back()->withErrors([
                'cierre' => 'La fecha de cierre ya pasó. Indicá una fecha futura para volver a habilitarlas.',
            ]);
        }

        $convocatoria->update([
            'cerrada_manualmente' => false,
            'apertura' => now()->lt($convocatoria->apertura) ? now() : $convocatoria->apertura,
            'cierre' => $nuevoCierre,
        ]);

        return back()->with('status', 'Inscripciones habilitadas en la web.'.$avisos->convocatoriaCambiada($convocatoria, $estabaAbierta, $request->user()));
    }
}
