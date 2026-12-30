<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Se habilitaron o se cerraron las inscripciones en la web. Le llega a cada ciudadano con cuenta. */
class InscripcionesWeb extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    /** @param string|null $cierre fecha de cierre ya escrita, solo si están abiertas */
    public function __construct(public bool $abiertas, public ?string $cierre = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->abiertas ? 'Ya podés inscribirte '.config('loteo.mails.nombre') : 'Cerraron las inscripciones de '.config('loteo.mails.nombre'))
            ->markdown($this->abiertas ? 'emails.inscripciones-abiertas' : 'emails.inscripciones-cerradas', [
                'nombre' => $notifiable->persona?->nombre,
                'cierre' => $this->cierre,
            ]);
    }
}
