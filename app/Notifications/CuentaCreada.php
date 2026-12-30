<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Bienvenida a quien la oficina le creó la cuenta. Con `token`, trae el enlace para elegir la clave; sin él, la clave
 * inicial se la dio la oficina en persona (nunca se manda por mail).
 * A quien se registra solo le llega la bienvenida junto con la verificación del email (App\Providers\MailServiceProvider).
 */
class CuentaCreada extends Notification
{
    public function __construct(public ?string $token = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Te damos la bienvenida a '.config('loteo.mails.nombre'))
            ->markdown('emails.cuenta-creada', [
                'nombre' => $notifiable->persona?->nombre,
                'eligeClave' => $this->token !== null,
                'url' => $this->token !== null
                    ? route('password.reset', ['token' => $this->token, 'email' => $notifiable->email])
                    : route('login'),
                'minutos' => config('auth.passwords.users.expire'),
            ]);
    }
}
