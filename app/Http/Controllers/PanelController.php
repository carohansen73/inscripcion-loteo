<?php

namespace App\Http\Controllers;

use App\Services\CuentaDeCobroService;
use App\Services\HomeCardsService;
use App\Services\InscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Mi panel": la home del alumno con sesión (estado de cada beca, próxima acción y, si le aprobaron una beca,
 * el aviso para cargar su cuenta de cobro). Las cuentas de administración no se inscriben, así que no lo usan: van
 * directo al panel de administración.
 */
class PanelController extends Controller
{
    public function index(Request $request, HomeCardsService $cards, InscriptionService $inscripciones, CuentaDeCobroService $cuentas): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->tieneRolDeAdministracion()) {
            return redirect()->route('admin.dashboard');
        }

        return view('student.panel', [
            'cards' => $cards->forUser($user),
            'headline' => $cards->headline($user),
            // null mientras no tenga ninguna beca aprobada.
            'cuenta' => $cuentas->paraElPanel($inscripciones->currentFor($user)),
        ]);
    }
}
