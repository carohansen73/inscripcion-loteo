<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCallRequest;
use App\Models\Call;
use App\Services\GestionDeConvocatoriasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Convocatorias: listado, crear la del año nuevo y cambiar nombre y fechas. Todas las rutas exigen el permiso
 * `gestionar_convocatorias` (lo da el superadmin, por usuario; ver routes/web.php). La lógica y el log, en `GestionDeConvocatoriasService`.
 */
class CallsController extends Controller
{
    public function index(GestionDeConvocatoriasService $convocatorias): View
    {
        return view('admin.convocatorias.index', [
            'convocatorias' => $convocatorias->listar(),
            'vigente' => Call::current(),
        ]);
    }

    public function create(): View
    {
        return view('admin.convocatorias.formulario', ['convocatoria' => null]);
    }

    public function store(SaveCallRequest $request, GestionDeConvocatoriasService $convocatorias): RedirectResponse
    {
        $convocatoria = $convocatorias->crear($request->user(), $request->validated());

        return redirect()->route('admin.convocatorias.index')->with('status', "Listo: creamos la convocatoria «{$convocatoria->name}».");
    }

    public function edit(Call $call): View
    {
        return view('admin.convocatorias.formulario', ['convocatoria' => $call->loadCount('inscriptions')]);
    }

    public function update(SaveCallRequest $request, Call $call, GestionDeConvocatoriasService $convocatorias): RedirectResponse
    {
        $convocatorias->actualizar($request->user(), $call, $request->validated());

        return redirect()->route('admin.convocatorias.index')->with('status', "Listo: guardamos las fechas de «{$call->name}».");
    }
}
