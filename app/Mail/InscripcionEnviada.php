<?php

namespace App\Mail;

use App\Models\Inscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mail de confirmación al alumno cuando envía su inscripción (lo dispara EnvioService::enviar).
 * Va por la cola: en producción tiene que haber un worker corriendo (`php artisan queue:work`).
 *
 * Dónde tocar:
 *  - El texto: resources/views/emails/inscripcion-enviada.blade.php.
 *  - El marco (cabecera, pie, colores): resources/views/vendor/mail y config/becas.php → mails.
 */
class InscripcionEnviada extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Inscription $inscripcion) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Recibimos tu inscripción — {$this->inscripcion->reference}");
    }

    public function content(): Content
    {
        $becas = $this->inscripcion->scholarships()->with('scholarship')->get()
            ->filter(fn ($pedida) => $pedida->status->isRequested())
            ->map(fn ($pedida) => $pedida->scholarship->name)
            ->all();

        return new Content(
            markdown: 'emails.inscripcion-enviada',
            with: [
                'nombre' => $this->inscripcion->applicant->first_name,
                'referencia' => $this->inscripcion->reference,
                'fecha' => $this->inscripcion->submitted_at->format('d/m/Y H:i'),
                'becas' => $becas,
                'urlPanel' => route('panel'),
            ],
        );
    }
}
