<?php

namespace App\Http\Controllers;

use App\Exceptions\InscriptionNotAllowedException;
use App\Models\Inscription;
use App\Services\EnvioService;
use App\Services\InscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Envía la inscripción desde "Revisar y enviar". La lógica está en EnvioService.
 */
class SubmissionController extends Controller
{
    public function __invoke(Request $request, InscriptionService $inscripciones, EnvioService $envio): RedirectResponse
    {
        if (Gate::denies('fill', Inscription::class)) {
            return redirect()->route('panel')->with('error', 'No tenés una inscripción abierta para enviar.');
        }

        $inscripcion = $inscripciones->currentFor($request->user());

        try {
            $envio->enviar($request->user(), $inscripcion);
        } catch (InscriptionNotAllowedException $e) {
            return redirect()->route('inscripcion.revisar')->with('error', $e->getMessage());
        }

        return redirect()->route('panel')->with(
            'status',
            'Enviamos tu inscripción (número '.$inscripcion->fresh()->reference.'). La vamos a revisar y te avisamos.',
        );
    }
}
