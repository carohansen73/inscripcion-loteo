<?php

namespace App\Http\Controllers;

use App\Services\HomeCardsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Mi panel": la home del alumno con sesión (estado de cada beca y próxima acción).
 */
class PanelController extends Controller
{
    public function index(Request $request, HomeCardsService $cards): View
    {
        $user = $request->user();

        return view('student.panel', [
            'cards' => $cards->forUser($user),
            'headline' => $cards->headline($user),
        ]);
    }
}
