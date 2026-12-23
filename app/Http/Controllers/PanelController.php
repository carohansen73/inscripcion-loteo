<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    /** "Mi inscripción": el estado de la inscripción del ciudadano. Las cuentas de administración van a su panel. */
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->tieneRolDeAdministracion()) {
            return redirect()->route('admin.inicio');
        }

        return view('ciudadano.panel');
    }
}
