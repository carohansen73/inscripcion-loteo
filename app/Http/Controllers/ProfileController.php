<?php

namespace App\Http\Controllers;

use App\Exceptions\PersonChangeNotAllowedException;
use App\Http\Requests\ChangeDniRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Services\CambioDeDniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, CambioDeDniService $cambioDeDni): View
    {
        return view('profile.edit', [
            'user' => $request->user()->load('person'),
            // Solo puede corregir su DNI mientras no haya enviado una inscripción (ver CambioDeDniService).
            'puedeCambiarElDni' => $cambioDeDni->puedeCambiarElPropio($request->user()),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $usuario = $request->user();
        $usuario->fill($request->safe()->only(['email']));

        $cambioElEmail = $usuario->isDirty('email');

        if ($cambioElEmail) {
            $usuario->email_verified_at = null;
        }

        $usuario->save();

        // El email nuevo tiene que demostrar que es de la persona: se le manda el enlace para verificarlo.
        if ($cambioElEmail) {
            $usuario->sendEmailVerificationNotification();
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Corrige el DNI propio (un error de tipeo al registrarse). Las reglas: CambioDeDniService.
     */
    public function updateDni(ChangeDniRequest $request, CambioDeDniService $cambioDeDni): RedirectResponse
    {
        try {
            $cambioDeDni->cambiarElPropio($request->user()->load('person'), $request->validated('dni'));
        } catch (PersonChangeNotAllowedException $e) {
            return Redirect::route('profile.edit')->withErrors(['dni' => $e->getMessage()])->withInput();
        }

        return Redirect::route('profile.edit')->with('status', 'dni-updated');
    }
}
