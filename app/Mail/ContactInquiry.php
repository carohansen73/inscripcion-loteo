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
 * Dónde tocar: el texto en resources/views/emails/contact-inquiry.blade.php; el destinatario en `LOTEO_MAIL_CONTACTO` del .env (ver config/loteo.php).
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
            subject: "Consulta de Mi Lote – Mi Casa — {$this->nombre}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // Lo escrito por quien consulta se escapa también como Markdown (no solo como HTML): si no, un
        // [texto](http://...) llegaría como enlace clickeable o una imagen se cargaría sola al abrir el mail.
        // El mensaje se cita línea por línea.
        $citado = collect(preg_split('/\R/', $this->mensaje))
            ->map(fn (string $linea) => '> '.$this->escaparMarkdown(e($linea)))
            ->implode("\n");

        return new Content(
            markdown: 'emails.contact-inquiry',
            with: [
                'mensajeCitado' => $citado,
                'nombreSeguro' => $this->escaparMarkdown($this->nombre),
                'emailSeguro' => $this->escaparMarkdown($this->email),
                'telefonoSeguro' => $this->escaparMarkdown($this->telefono),
            ],
        );
    }

    /**
     * Antepone una barra a los caracteres que Markdown interpretaría (enlaces, imágenes, listas, tablas, énfasis).
     */
    private function escaparMarkdown(string $texto): string
    {
        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!|~>])/', '\\\\$1', $texto);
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
