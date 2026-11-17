<?php

namespace App\Mail;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * El mail que recibe quien fue registrado como administrador (o superadmin) desde el panel: le dice que lo registraron
 * y le da el enlace para elegir su clave. Nadie conoce la clave inicial (es al azar): con este enlace la elige.
 * Se manda al registrarlo y cada vez que Sistemas usa "Reenviar enlace" en Usuarios.
 *
 * El enlace es el mismo de "Olvidé mi contraseña" (`password.reset`) y dura lo que diga `auth.passwords.users.expire`.
 *
 * Dónde tocar: el texto en resources/views/emails/alta-de-administracion.blade.php; quién lo manda, en
 * `GestionDeUsuariosService::enviarEnlaceDeClave`.
 */
class AltaDeAdministracion extends Mailable
{
    public function __construct(
        public readonly User $usuario,
        public readonly string $token,
        public readonly ?UserRole $rol,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Te registraron en el panel de '.config('becas.mails.nombre'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.alta-de-administracion',
            with: [
                'nombre' => $this->usuario->person?->first_name ?? $this->usuario->email,
                // Ojo: no llamarlo `rol`, que ya es una propiedad pública del mail y pisaría este texto.
                'comoQuien' => $this->rol === UserRole::Superadmin ? 'superadministrador' : 'administrador',
                'url' => route('password.reset', ['token' => $this->token, 'email' => $this->usuario->email]),
                'minutos' => (int) config('auth.passwords.users.expire'),
                'contacto' => config('becas.mails.contacto'),
            ],
        );
    }
}
