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
 *  - Qué dice cada estado: textos() de este archivo. El de "aprobada" le pide cargar la cuenta de cobro (con el botón a
 *    /cuenta) mientras no la haya cargado; si ya la tiene, se lo dice y no se la pide de nuevo.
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
                'urlCuenta' => $this->hayQueCargarLaCuenta() ? route('cuenta') : null,
            ],
        );
    }

    /**
     * Si la beca está aprobada y el alumno todavía no cargó su cuenta de cobro. Es una sola cuenta por inscripción:
     * si ya la cargó (por ejemplo con otra beca aprobada antes), no se la vuelve a pedir.
     */
    private function hayQueCargarLaCuenta(): bool
    {
        return $this->becaPedida->status === ScholarshipStatus::Aprobada
            && $this->inscripcion->payment_account_id === null;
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
                'texto' => $this->hayQueCargarLaCuenta()
                    ? 'Tenemos buenas noticias: tu beca fue aprobada. Para poder pagártela, tenés que cargar tu cuenta de cobro: el CBU de una cuenta del Banco Provincia a nombre tuyo, de tu madre o de tu padre, y una captura donde se vea el número. Es una sola cuenta para todas tus becas aprobadas, así que la cargás una única vez.'
                    : 'Tenemos buenas noticias: tu beca fue aprobada. Ya tenés tu cuenta de cobro cargada (es una sola para todas tus becas aprobadas), así que no tenés que hacer nada más.',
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
