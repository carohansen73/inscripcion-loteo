<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user()->load('person'),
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
}
