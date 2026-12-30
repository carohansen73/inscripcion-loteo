<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConvocatoriaFechasController extends Controller
{
    public function __invoke(Request $request, Convocatoria $convocatoria): RedirectResponse
    {
        $datos = $request->validate([
            'apertura' => ['required', 'date'],
            'cierre' => ['required', 'date', 'after:apertura'],
        ]);

        $convocatoria->update([
            'apertura' => $datos['apertura'],
            'cierre' => $datos['cierre'],
        ]);

        return back()->with('status', 'Fechas de la convocatoria actualizadas.');
    }
}
