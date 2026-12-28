<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardEstadisticasService;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(DashboardEstadisticasService $estadisticasService): View
    {
        $estadisticas = $estadisticasService->obtenerResumen();

        return view('admin.inicio', compact('estadisticas'));
    }
}
