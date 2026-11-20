<?php

namespace App\Http\Controllers;

use App\Enums\AbsenceReason;
use App\Enums\FamilySlot;
use App\Enums\Housing;
use App\Enums\MaritalStatus;
use App\Enums\Sex;
use App\Http\Resources\DocumentRequestResource;
use App\Models\Inscription;
use App\Models\Institution;
use App\Services\CambioDeDniService;
use App\Services\DocumentosService;
use App\Services\EnvioService;
use App\Services\FamiliaService;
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
    public function identity(Request $request, PasosService $pasos, CambioDeDniService $cambioDeDni, DocumentosService $documentos, InscriptionService $inscripciones): View|RedirectResponse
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
            // Los documentos que se le piden a cada hijo: se dibujan en la tarjeta de cada uno, también antes de guardarlo.
            'documentosDelHijo' => Gate::allows('cargarHijos', Inscription::class)
                ? DocumentRequestResource::collection($documentos->plantillaDeHijo($inscripciones->currentFor($request->user())))->resolve()
                : [],
            // El DNI se ve bloqueado en este paso: el aviso dice dónde corregirlo (el perfil, o escribir a la oficina).
            'puedeCambiarElDni' => $cambioDeDni->puedeCambiarElPropio($request->user()->load('person')),
        ]);
    }

    public function mother(Request $request, PasosService $pasos, InscriptionService $inscripciones, FamiliaService $familia): View|RedirectResponse
    {
        return $this->familyScreen($request, FamilySlot::Madre, $pasos, $inscripciones, $familia);
    }

    public function father(Request $request, PasosService $pasos, InscriptionService $inscripciones, FamiliaService $familia): View|RedirectResponse
    {
        return $this->familyScreen($request, FamilySlot::Padre, $pasos, $inscripciones, $familia);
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

    /**
     * El paso de Transporte: el alumno menor carga a su madre o a su padre (o tutora o tutor).
     */
    public function parent(Request $request, PasosService $pasos, InscriptionService $inscripciones, FamiliaService $familia): View|RedirectResponse
    {
        return $this->familyScreen($request, FamilySlot::Progenitor, $pasos, $inscripciones, $familia);
    }

    /**
     * Pantalla de madre, padre o el casillero de Transporte: es la misma vista para los tres, cambia el casillero.
     */
    private function familyScreen(Request $request, FamilySlot $casillero, PasosService $pasos, InscriptionService $inscripciones, FamiliaService $familia): View|RedirectResponse
    {
        if (Gate::denies('cargarFamiliar', [Inscription::class, $casillero])) {
            return redirect()->route('panel')->with('error', 'No tenés una inscripción abierta para completar.');
        }

        $inscripcion = $inscripciones->currentFor($request->user());
        $tipo = $inscripciones->tipoQueRige($inscripcion);

        return view('student.inscription.family', [
            'marco' => $pasos->marcoDe($request->user(), $casillero->value),
            'casillero' => $casillero,
            // Solo Estudio permite madre/padre ausente y pide ocupación e ingresos.
            'permiteAusencia' => $tipo->allowsMissingParent(),
            'pideIngresos' => $tipo->asksParentIncome(),
            'sexes' => Sex::cases(),
            'motivos' => AbsenceReason::cases(),
            // En Transporte el alumno elige si carga a su madre (o tutora) o a su padre (o tutor).
            'vinculosParaElegir' => $casillero === FamilySlot::Progenitor ? $familia->vinculosElegibles($inscripcion) : [],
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
            // Las activas y, si ya tenía una elegida que se desactivó, esa también.
            'instituciones' => Institution::disponibles($inscripcion?->institution_id)->orderBy('sort')->orderBy('name')->get(),
        ]);
    }
}
