<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroRequest;
use App\Services\RegistroService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Registra al usuario, le manda el mail de verificación y lo deja logueado.
     * Hasta verificar el email, el middleware `verified` lo lleva a la pantalla de aviso.
     */
    public function store(RegistroRequest $request, RegistroService $registro): RedirectResponse
    {
        $usuario = $registro->registrar($request->validated());

        event(new Registered($usuario));

        Auth::login($usuario);

        return redirect(route('panel', absolute: false));
    }
}
