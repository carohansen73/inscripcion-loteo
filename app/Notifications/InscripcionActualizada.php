<?php

namespace App\Notifications;

use App\Enums\EstadoInscripcion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Cambió el estado de la inscripción o la oficina dejó una observación. */
class InscripcionActualizada extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(
        public EstadoInscripcion $estado,
        public bool $cambioElEstado,
        public ?string $mensaje,
        public ?string $nombre,
        public bool $tieneCuenta,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$asunto, $texto] = $this->textos();

        return (new MailMessage)
            ->subject($asunto)
            ->markdown('emails.inscripcion-actualizada', [
                'titulo' => $asunto,
                'texto' => $texto,
                'estado' => $this->estado,
                'mensaje' => $this->mensaje,
                'nombre' => $this->nombre,
                'tieneCuenta' => $this->tieneCuenta,
            ]);
    }

    /** @return array{string, string} asunto y explicación */
    private function textos(): array
    {
        if (! $this->cambioElEstado) {
            return ['La oficina dejó una observación en tu inscripción', 'Revisamos tu inscripción y te dejamos un mensaje.'];
        }

        return match ($this->estado) {
            EstadoInscripcion::Borrador => ['Tu inscripción está en curso', 'Tu inscripción volvió a quedar abierta: todavía no está enviada.'],
            EstadoInscripcion::EnRevision => ['Tu inscripción está en revisión', 'Recibimos tu inscripción y la estamos revisando. Te avisamos por este medio cuando haya novedades.'],
            EstadoInscripcion::Incompleta => ['Tu inscripción necesita correcciones', 'Revisamos tu inscripción y hay datos o documentos que faltan o que hay que corregir.'],
            EstadoInscripcion::Aceptada => ['Tu inscripción fue aceptada', 'Tu inscripción cumple con los requisitos: participás del sorteo.'],
            EstadoInscripcion::Rechazada => ['Tu inscripción fue rechazada', 'Revisamos tu inscripción y no cumple con los requisitos.'],
        };
    }
}
