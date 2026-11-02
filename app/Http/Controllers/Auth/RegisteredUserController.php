<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\UserRegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Registra al usuario, le manda el mail de verificación y lo deja logueado.
     * Hasta verificar el email, el middleware `verified` lo lleva a la pantalla de aviso.
     */
    public function store(RegisterRequest $request, UserRegistrationService $registration): RedirectResponse
    {
        $user = $registration->register($request->validated());

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('panel', absolute: false));
    }
}
