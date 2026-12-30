<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

/** Textos propios para los mails que manda Laravel: verificar el email y recuperar la clave. */
class MailServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Quien se acaba de registrar recibe la bienvenida y la verificación en un solo mail.
        VerifyEmail::toMailUsing(fn (User $usuario, string $url) => (new MailMessage)
            ->subject($usuario->wasRecentlyCreated ? 'Te damos la bienvenida a '.config('loteo.mails.nombre') : 'Confirmá tu email')
            ->markdown('emails.verificar-email', [
                'bienvenida' => $usuario->wasRecentlyCreated,
                'nombre' => $usuario->persona?->nombre,
                'url' => $url,
                'minutos' => config('auth.verification.expire', 60),
            ]));

        ResetPassword::toMailUsing(fn (User $usuario, string $token) => (new MailMessage)
            ->subject('Elegí una clave nueva')
            ->markdown('emails.recuperar-clave', [
                'nombre' => $usuario->persona?->nombre,
                'url' => route('password.reset', ['token' => $token, 'email' => $usuario->email]),
                'minutos' => config('auth.passwords.users.expire'),
            ]));
    }
}
