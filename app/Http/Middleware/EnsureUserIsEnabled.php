<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el usuario con sesión abierta fue deshabilitado, le cierra la sesión en ese mismo pedido.
 * Corre en el grupo web y, como alias `enabled`, en las rutas de /api (que no pasan por el grupo web).
 */
class EnsureUserIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isDisabled()) {
            return $next($request);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            abort(401, __('account.disabled'));
        }

        return redirect()->route('login')->withErrors(['email' => __('account.disabled')]);
    }
}
