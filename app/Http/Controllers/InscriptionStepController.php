<?php

namespace App\Http\Controllers;

use App\Enums\MaritalStatus;
use App\Enums\Sex;
use App\Models\Inscription;
use App\Models\Institution;
use App\Services\InscriptionService;
use App\Services\PasosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de cada paso del formulario. Solo arman la página: los datos se cargan y se guardan
 * desde el navegador con la API.
 */
class InscriptionStepController extends Controller
{
    public function identity(Request $request, PasosService $pasos): View|RedirectResponse
    {
        if (Gate::denies('fill', Inscription::class)) {
            return redirect()->route('panel')->with('error', 'No tenés una inscripción abierta para completar.');
        }

        return view('student.inscription.identity', [
            // Progreso, "Guardar y continuar" y bajas: ver PasosService.
            'marco' => $pasos->marcoDe($request->user(), 'identidad'),
            'sexes' => Sex::cases(),
            'maritalStatuses' => MaritalStatus::cases(),
            // La sección "Tus hijos" solo aparece si pidió una beca que los pida (Estudio).
            'pideHijos' => Gate::allows('cargarHijos', Inscription::class),
        ]);
    }

    public function studies(Request $request, PasosService $pasos, InscriptionService $inscripciones): View|RedirectResponse
    {
        if (Gate::denies('fill', Inscription::class)) {
            return redirect()->route('panel')->with('error', 'No tenés una inscripción abierta para completar.');
        }

        $inscripcion = $inscripciones->currentFor($request->user());

        return view('student.inscription.studies', [
            'marco' => $pasos->marcoDe($request->user(), 'estudios'),
            // Solo Estudio pide el año que cursa y la ciudad (ver ScholarshipType::pideAnioYCiudad).
            'pideAnioYCiudad' => $inscripciones->tipoQueRige($inscripcion)?->pideAnioYCiudad() === true,
            'instituciones' => Institution::where('is_active', true)->orderBy('sort')->orderBy('name')->get(),
        ]);
    }
}
