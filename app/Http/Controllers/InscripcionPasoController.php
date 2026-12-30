<?php

namespace App\Http\Controllers;

use App\Enums\PasoInscripcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de cada paso de la inscripción. Los datos los cargan y guardan por API. */
class InscripcionPasoController extends Controller
{
    public function __invoke(Request $request, PasoInscripcion $paso): View|RedirectResponse
    {
        if ($request->user()->tieneRolDeAdministracion()) {
            return redirect()->route('admin.inicio');
        }

        // Ya enviada: no se modifica, se sigue desde "Mi panel".
        $inscripcion = $request->user()->persona?->inscripciones()->latest('id')->first();

        if ($inscripcion && ! $inscripcion->estado->admiteCambios()) {
            return redirect()->route('panel');
        }

        return view('ciudadano.inscripcion.'.$paso->value, ['paso' => $paso]);
    }
}
