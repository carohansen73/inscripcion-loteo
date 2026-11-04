<?php

namespace App\Mail;

use App\Enums\ScholarshipStatus;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Avisa al alumno que cambió el estado de una de sus becas (en revisión, incompleta, aprobada,
 * rechazada), con la observación de la Oficina de Becas si la hay. Va por la cola.
 *
 * Se manda así (desde donde se cambie el estado):
 *     Mail::to($email)->queue(new EstadoDeInscripcionCambiado($inscripcion, $becaPedida, 'Falta el DNI dorso.'));
 *
 * Dónde tocar:
 *  - Qué dice cada estado: textos() de este archivo.
 *  - El aspecto: resources/views/emails/estado-de-inscripcion.blade.php y el marco en resources/views/vendor/mail.
 */
class EstadoDeInscripcionCambiado extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Inscription $inscripcion,
        public InscriptionScholarship $becaPedida,
        // No es pública: las propiedades públicas pasan tal cual a la vista y pisarían la observación ya limpia de content().
        protected ?string $observacion = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->becaPedida->scholarship->name}: {$this->textos()['titulo']}");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.estado-de-inscripcion',
            with: [
                'nombre' => $this->inscripcion->applicant->first_name,
                'beca' => $this->becaPedida->scholarship->name,
                'referencia' => $this->inscripcion->reference,
                'estado' => $this->becaPedida->status->label(),
                'titulo' => $this->textos()['titulo'],
                'texto' => $this->textos()['texto'],
                'observacion' => filled($this->observacion) ? trim($this->observacion) : null,
                'urlPanel' => route('panel'),
            ],
        );
    }

    /**
     * Título y texto de cada estado.
     *
     * @return array{titulo: string, texto: string}
     */
    private function textos(): array
    {
        return match ($this->becaPedida->status) {
            ScholarshipStatus::EnRevision => [
                'titulo' => 'Estamos revisando tu inscripción',
                'texto' => 'Tu inscripción está en revisión. Te vamos a avisar por este medio cuando tengamos novedades.',
            ],
            ScholarshipStatus::Incompleta => [
                'titulo' => 'Tu inscripción necesita correcciones',
                'texto' => 'Revisamos tu inscripción y hay algo para completar o corregir. Entrá a tu panel, hacé los cambios y volvé a enviarla.',
            ],
            ScholarshipStatus::Aprobada => [
                'titulo' => '¡Tu beca fue aprobada!',
                'texto' => 'Tenemos buenas noticias: tu beca fue aprobada. Entrá a tu panel para ver los pasos que siguen.',
            ],
            ScholarshipStatus::Rechazada => [
                'titulo' => 'Tu inscripción no fue aprobada',
                'texto' => 'Revisamos tu inscripción y, lamentablemente, esta vez no pudimos aprobarla.',
            ],
            default => [
                'titulo' => 'Cambió el estado de tu inscripción',
                'texto' => "El estado de tu inscripción ahora es «{$this->becaPedida->status->label()}».",
            ],
        };
    }
}
