<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InstitutionChangeNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InstitutionListRequest;
use App\Http\Requests\Admin\MergeInstitutionRequest;
use App\Http\Requests\Admin\SaveInstitutionRequest;
use App\Models\Institution;
use App\Services\GestionDeInstitucionesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Instituciones del formulario de Estudios: listado, agregar, editar, activar o desactivar, unificar duplicadas y
 * eliminar las que nadie usa. Todas las rutas exigen el permiso `gestionar_instituciones` (lo trae todo administrador;
 * ver routes/web.php). La lógica y las reglas, en `GestionDeInstitucionesService`; si una no se cumple se vuelve a la
 * pantalla con el motivo.
 */
class InstitutionsController extends Controller
{
    public function index(InstitutionListRequest $request, GestionDeInstitucionesService $instituciones): View
    {
        return view('admin.instituciones.index', [
            'instituciones' => $instituciones->listar($request->filtros()),
            'filtros' => $request->filtros(),
        ]);
    }

    public function create(): View
    {
        return view('admin.instituciones.formulario', ['institucion' => null]);
    }

    public function store(SaveInstitutionRequest $request, GestionDeInstitucionesService $instituciones): RedirectResponse
    {
        $institucion = $instituciones->crear($request->user(), $request->validated());

        return redirect()->route('admin.instituciones.index', ['buscar' => $institucion->name])
            ->with('status', "Listo: agregamos «{$institucion->name}».");
    }

    public function edit(Institution $institution, GestionDeInstitucionesService $instituciones): View
    {
        return view('admin.instituciones.formulario', [
            'institucion' => $institution,
            'inscripciones' => $instituciones->cantidadDeInscripciones($institution),
        ]);
    }

    public function update(SaveInstitutionRequest $request, Institution $institution, GestionDeInstitucionesService $instituciones): RedirectResponse
    {
        $instituciones->actualizar($request->user(), $institution, $request->validated());

        return redirect()->route('admin.instituciones.index', ['buscar' => $institution->name])
            ->with('status', "Listo: guardamos «{$institution->name}».");
    }

    public function toggle(Request $request, Institution $institution, GestionDeInstitucionesService $instituciones): RedirectResponse
    {
        $instituciones->cambiarEstado($request->user(), $institution);

        return back()->with('status', $institution->is_active
            ? "Listo: «{$institution->name}» vuelve a ofrecerse a los alumnos."
            : "Listo: «{$institution->name}» ya no se ofrece a los alumnos nuevos. Las inscripciones que la tienen la conservan.");
    }

    public function mergeForm(Institution $institution, GestionDeInstitucionesService $instituciones): View
    {
        return view('admin.instituciones.unificar', [
            'institucion' => $institution,
            'inscripciones' => $instituciones->cantidadDeInscripciones($institution),
            'candidatas' => Institution::where('is_active', true)->whereKeyNot($institution->getKey())->orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    public function merge(MergeInstitutionRequest $request, Institution $institution, GestionDeInstitucionesService $instituciones): RedirectResponse
    {
        $destino = Institution::findOrFail($request->validated('destino_id'));
        $nombreDeLaRepetida = $institution->name;

        try {
            $pasaron = $instituciones->unificar($request->user(), $institution, $destino);
        } catch (InstitutionChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.instituciones.index', ['buscar' => $destino->name])
            ->with('status', "Listo: unificamos «{$nombreDeLaRepetida}» con «{$destino->name}». Pasaron {$pasaron} ".($pasaron === 1 ? 'inscripción' : 'inscripciones').'.');
    }

    public function destroy(Request $request, Institution $institution, GestionDeInstitucionesService $instituciones): RedirectResponse
    {
        $nombre = $institution->name;

        try {
            $instituciones->eliminar($request->user(), $institution);
        } catch (InstitutionChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.instituciones.index')->with('status', "Listo: eliminamos «{$nombre}».");
    }
}
