<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Consulta enviada desde el formulario de contacto de la home (le llega a quien atiende las consultas).
 * Al responder, la respuesta va a quien consultó (reply-to).
 *
 * Dónde tocar: el texto en resources/views/emails/contact-inquiry.blade.php; el destinatario en `BECAS_MAIL_CONTACTO` del .env (ver config/becas.php).
 */
class ContactInquiry extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public string $nombre,
        public string $email,
        public string $telefono,
        public string $mensaje, )
    {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [$this->email],
            subject: "Consulta de becas — {$this->nombre}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // El mensaje se cita línea por línea (escapado), para que lo escrito por quien consulta no se interprete como formato.
        $citado = collect(preg_split('/\R/', $this->mensaje))
            ->map(fn (string $linea) => '> '.e($linea))
            ->implode("\n");

        return new Content(
            markdown: 'emails.contact-inquiry',
            with: ['mensajeCitado' => $citado],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
