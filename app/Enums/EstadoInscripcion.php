<?php

namespace App\Enums;

/** Estado de una inscripción. La oficina evalúa "cumple / no cumple" (pliego, punto 8). */
enum EstadoInscripcion: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case Incompleta = 'incompleta';
    case Aceptada = 'aceptada';
    case Rechazada = 'rechazada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'En curso',
            self::EnRevision => 'En revisión',
            self::Incompleta => 'Incompleta',
            self::Aceptada => 'Aceptada',
            self::Rechazada => 'Rechazada',
        };
    }

    /** ¿El solicitante todavía puede modificarla? */
    public function admiteCambios(): bool
    {
        return in_array($this, [self::Borrador, self::Incompleta], true);
    }
}
