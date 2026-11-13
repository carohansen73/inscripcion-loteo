<?php

namespace App\Http\Controllers\Api;

use App\Enums\DocumentSubject;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscription\PaymentAccountRequest;
use App\Services\CuentaDeCobroService;
use Illuminate\Http\JsonResponse;

/**
 * API de la cuenta de cobro del alumno logueado (una sola por inscripción, sirve para todas sus becas).
 *
 *  - POST /api/payment-account → carga la cuenta (campos: holder, cbu, imagen y, si hace falta,
 *    document_number, cuil, first_name, last_name). Si ya tenía una, la reemplaza como vigente.
 *
 * No hay GET: el CBU nunca se devuelve, y lo que muestra la pantalla lo arma el servidor.
 */
class PaymentAccountController extends Controller
{
    public function store(PaymentAccountRequest $peticion, CuentaDeCobroService $cuentas): JsonResponse
    {
        $cuentas->guardar(
            $peticion->inscripcion(),
            $peticion->user(),
            DocumentSubject::from($peticion->validated('holder')),
            $peticion->validated('cbu'),
            $peticion->file('imagen'),
            $peticion->safe()->except(['holder', 'cbu', 'imagen']),
        );

        // El navegador vuelve a Mi panel y ahí se muestra este aviso.
        session()->flash('status', 'Listo, guardamos tu cuenta de cobro.');

        return response()->json(['data' => $cuentas->cuentaActual($peticion->inscripcion())], 201);
    }
}
