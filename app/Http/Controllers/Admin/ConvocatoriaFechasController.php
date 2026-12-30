<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Services\AvisosPorMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConvocatoriaFechasController extends Controller
{
    public function __invoke(Request $request, Convocatoria $convocatoria, AvisosPorMailService $avisos): RedirectResponse
    {
        $datos = $request->validate([
            'apertura' => ['required', 'date'],
            'cierre' => ['required', 'date', 'after:apertura'],
        ]);

        $estabaAbierta = $convocatoria->estaAbierta();

        $convocatoria->update([
            'apertura' => $datos['apertura'],
            'cierre' => $datos['cierre'],
        ]);
        Auditoria::create([
            'actor_id' => $request->user()->id, 'evento' => 'convocatoria_fechas',
            'sujeto_tipo' => 'convocatoria', 'sujeto_id' => $convocatoria->id, 'datos' => $convocatoria->only(['apertura', 'cierre']),
        ]);

        return back()->with('status', 'Fechas de la convocatoria actualizadas.'.$avisos->convocatoriaCambiada($convocatoria, $estabaAbierta, $request->user()));
    }
}
