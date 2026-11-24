<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserPermission;
use App\Exceptions\PersonChangeNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangePersonDniRequest;
use App\Http\Requests\Admin\PersonSearchRequest;
use App\Http\Requests\Admin\UpdatePersonRequest;
use App\Models\Person;
use App\Services\CambioDeDniService;
use App\Services\GestionDePersonasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Personas: buscar a cualquier persona cargada (también familiares sin cuenta), ver en qué inscripciones aparece y corregir
 * su nombre, fecha de nacimiento y DNI. Todas las rutas exigen el permiso `gestionar_personas` (ver routes/web.php). La
 * lógica y las reglas están en `GestionDePersonasService`.
 */
class PeopleController extends Controller
{
    public function index(PersonSearchRequest $request, GestionDePersonasService $personas): View
    {
        $texto = $request->texto();

        return view('admin.personas.index', [
            'texto' => $texto,
            'personas' => $texto === null ? null : $personas->buscar($texto),
        ]);
    }

    public function show(Request $request, Person $person, GestionDePersonasService $personas, CambioDeDniService $cambioDeDni): View
    {
        return view('admin.personas.ver', [
            'persona' => $person->load('user'),
            'apariciones' => $personas->apariciones($person, $request->user()->can(UserPermission::VerInscripciones->value)),
            'sePuedeCorregir' => $person->user_id === null,
            'sePuedeCambiarElDni' => $cambioDeDni->puedeCorregirPorAdministracion($request->user(), $person),
        ]);
    }

    public function update(UpdatePersonRequest $request, Person $person, GestionDePersonasService $personas): RedirectResponse
    {
        try {
            $personas->corregir($request->user(), $person, $request->validated());
        } catch (PersonChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.personas.ver', $person)->with('status', 'Listo: guardamos los datos de la persona.');
    }

    /**
     * Corrige el DNI de una persona (con o sin cuenta). Las reglas: CambioDeDniService.
     */
    public function updateDni(ChangePersonDniRequest $request, Person $person, CambioDeDniService $cambioDeDni): RedirectResponse
    {
        try {
            $cambioDeDni->corregirPorAdministracion($request->user(), $person, $request->validated('dni'), $request->validated('cuil') ?: null);
        } catch (PersonChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('admin.personas.ver', $person)->with('status', 'Listo: cambiamos el DNI de la persona'.($request->validated('cuil') ? ' y su CUIL.' : '.'));
    }
}
