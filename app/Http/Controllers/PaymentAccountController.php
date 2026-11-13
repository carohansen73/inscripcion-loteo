<?php

namespace App\Http\Controllers;

use App\Models\Inscription;
use App\Services\CuentaDeCobroService;
use App\Services\InscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantalla "Mi cuenta de cobro". Solo arma la página: la cuenta se guarda desde el navegador con la API
 * (`POST /api/payment-account`, ver resources/js/pages/cuenta.js). Solo entra quien tiene una beca aprobada.
 */
class PaymentAccountController extends Controller
{
    public function show(Request $peticion, InscriptionService $inscripciones, CuentaDeCobroService $cuentas): View|RedirectResponse
    {
        if (Gate::denies('cargarCuenta', Inscription::class)) {
            return redirect()->route('panel')->with('error', 'Vas a poder cargar tu cuenta de cobro cuando te aprueben una beca.');
        }

        $inscripcion = $inscripciones->currentFor($peticion->user());

        return view('student.account.edit', [
            'cuentaActual' => $cuentas->cuentaActual($inscripcion),
            'titulares' => $cuentas->titulares($inscripcion),
            'prefijoCbu' => config('becas.cuenta.prefijo_cbu'),
        ]);
    }
}
