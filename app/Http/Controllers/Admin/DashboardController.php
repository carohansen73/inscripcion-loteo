<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ResumenAdminService;
use Illuminate\View\View;

/**
 * Inicio del panel de administración (el acceso lo controla el permiso en routes/web.php).
 */
class DashboardController extends Controller
{
    public function index(ResumenAdminService $resumen): View
    {
        return view('admin.dashboard', $resumen->inicio());
    }
}
