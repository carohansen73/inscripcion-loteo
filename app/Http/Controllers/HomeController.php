<?php

namespace App\Http\Controllers;

use App\Services\HomeCardsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Home pública. Quien ya tiene sesión va a "Mi panel" (la administración, a su panel).
 */
class HomeController extends Controller
{
    public function index(Request $request, HomeCardsService $cards): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route($request->user()->tieneRolDeAdministracion() ? 'admin.dashboard' : 'panel');
        }

        return view('student.home', ['cards' => $cards->forGuest()]);
    }
}
