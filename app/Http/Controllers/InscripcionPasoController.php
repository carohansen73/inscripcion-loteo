<?php

namespace App\Http\Controllers;

use App\Enums\PasoInscripcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de cada paso de la inscripción. Por ahora solo muestran el formulario: todavía no guardan. */
class InscripcionPasoController extends Controller
{
    public function __invoke(Request $request, PasoInscripcion $paso): View|RedirectResponse
    {
        if ($request->user()->tieneRolDeAdministracion()) {
            return redirect()->route('admin.inicio');
        }

        return view('ciudadano.inscripcion.'.$paso->value, ['paso' => $paso]);
    }
}
