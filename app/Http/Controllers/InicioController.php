<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    /** Página pública. Con sesión iniciada lleva directo al panel. */
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('panel');
        }

        return view('inicio');
    }
}
