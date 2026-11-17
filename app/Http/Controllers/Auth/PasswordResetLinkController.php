<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink($request->only('email'));

        // La respuesta es siempre la misma, exista o no una cuenta con ese email (o esté deshabilitada, o ya se haya
        // mandado un enlace hace poco): así nadie puede usar esta pantalla para averiguar qué emails tienen cuenta.
        return back()->with('status', 'Si ese email tiene una cuenta, te mandamos el enlace para elegir una clave nueva. Puede tardar unos minutos: revisá también la carpeta de spam.');
    }
}
