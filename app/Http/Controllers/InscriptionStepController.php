<?php

namespace App\Http\Controllers;

use App\Enums\AbsenceReason;
use App\Enums\HouseholdRelationship;
use App\Enums\Housing;
use App\Enums\MaritalStatus;
use App\Enums\Sex;
use App\Models\Inscription;
use App\Models\Institution;
use App\Services\EnvioService;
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

    public function mother(Request $request, PasosService $pasos, InscriptionService $inscripciones): View|RedirectResponse
    {
        return $this->familyScreen($request, HouseholdRelationship::Madre, $pasos, $inscripciones);
    }

    public function father(Request $request, PasosService $pasos, InscriptionService $inscripciones): View|RedirectResponse
    {
        return $this->familyScreen($request, HouseholdRelationship::Padre, $pasos, $inscripciones);
    }

    public function extra(Request $request, PasosService $pasos): View|RedirectResponse
    {
        if (Gate::denies('cargarExtra', Inscription::class)) {
            return redirect()->route('panel')->with('error', 'No tenés una inscripción abierta para completar.');
        }

        return view('student.inscription.extra', [
            'marco' => $pasos->marcoDe($request->user(), 'extra'),
            'viviendas' => Housing::cases(),
        ]);
    }

    /**
     * "Revisar y enviar": qué le falta a cada paso y el botón de envío.
     */
    public function review(Request $request, PasosService $pasos, InscriptionService $inscripciones, EnvioService $envio): View|RedirectResponse
    {
        if (Gate::denies('fill', Inscription::class)) {
            return redirect()->route('panel')->with('error', 'No tenés una inscripción abierta para completar.');
        }

        $marco = $pasos->marcoDe($request->user(), 'revisar');
        $resumen = $envio->revisar($inscripciones->currentFor($request->user()));

        // Los pasos de datos, en el orden de la barra de progreso (se saltea el propio "Revisar y enviar").
        $pasosARevisar = array_values(array_filter($marco['pasos'], fn ($paso) => isset($resumen[$paso->clave])));

        return view('student.inscription.review', [
            'marco' => $marco,
            'pasosARevisar' => $pasosARevisar,
            'resumen' => $resumen,
            'estaCompleta' => collect($resumen)->every(fn ($paso) => $paso->estaCompleto()),
        ]);
    }

    public function guardian(Request $request, PasosService $pasos, InscriptionService $inscripciones): View|RedirectResponse
    {
        return $this->familyScreen($request, HouseholdRelationship::Responsable, $pasos, $inscripciones);
    }

    /**
     * Pantalla de madre, padre o responsable: es la misma vista para los tres, cambia el vínculo.
     */
    private function familyScreen(Request $request, HouseholdRelationship $vinculo, PasosService $pasos, InscriptionService $inscripciones): View|RedirectResponse
    {
        if (Gate::denies('cargarFamiliar', [Inscription::class, $vinculo])) {
            return redirect()->route('panel')->with('error', 'No tenés una inscripción abierta para completar.');
        }

        $tipo = $inscripciones->tipoQueRige($inscripciones->currentFor($request->user()));

        return view('student.inscription.family', [
            'marco' => $pasos->marcoDe($request->user(), $vinculo->value),
            'vinculo' => $vinculo,
            // Solo Estudio permite madre/padre ausente y pide ocupación e ingresos.
            'permiteAusencia' => $tipo->allowsMissingParent(),
            'pideIngresos' => $tipo->asksParentIncome(),
            'sexes' => Sex::cases(),
            'motivos' => AbsenceReason::cases(),
            // En Transporte el alumno dice si su responsable es la madre, el padre u otra persona.
            'vinculosParaElegir' => $vinculo === HouseholdRelationship::Responsable
                ? [HouseholdRelationship::Madre, HouseholdRelationship::Padre, HouseholdRelationship::Responsable]
                : [],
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
            // El pasaje es de Transporte: se pide aunque rija Estudio si también pidió Transporte.
            'pidePasaje' => $inscripciones->pideValorDelPasaje($inscripcion),
            'instituciones' => Institution::where('is_active', true)->orderBy('sort')->orderBy('name')->get(),
        ]);
    }
}
