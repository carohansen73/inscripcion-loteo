<?php

namespace App\Http\Controllers;

use App\Exceptions\InscriptionNotAllowedException;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;
use App\Services\InscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Pedir una beca y darse de baja de ella desde las tarjetas de "Mi panel".
 */
class InscriptionController extends Controller
{
    public function store(Request $request, Scholarship $scholarship, InscriptionService $service): RedirectResponse
    {
        try {
            $service->enroll($request->user(), $scholarship);
        } catch (InscriptionNotAllowedException $e) {
            return redirect()->route('panel')->with('error', $e->getMessage());
        }

        // Va directo al primer paso del formulario (Identidad), no de vuelta al panel.
        return redirect()->route('inscripcion.identidad');
    }

    public function destroy(Request $request, Scholarship $scholarship, InscriptionService $service): RedirectResponse
    {
        // Se busca solo entre las becas del propio alumno: las ajenas dan 404.
        $requested = InscriptionScholarship::query()
            ->where('scholarship_id', $scholarship->id)
            ->whereHas('inscription.applicant', fn ($query) => $query->where('user_id', $request->user()->id))
            ->firstOrFail();

        Gate::authorize('withdraw', $requested);

        $service->withdraw($request->user(), $requested);

        return redirect()->route('panel')->with('status', "Te diste de baja de la {$scholarship->name}.");
    }
}
