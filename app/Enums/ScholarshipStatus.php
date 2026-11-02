<?php

namespace App\Enums;

/**
 * Único estado de cada beca pedida en una inscripción (inscription_scholarships.status). Los valores se guardan en español.
 */
enum ScholarshipStatus: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case Incompleta = 'incompleta';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Vencida = 'vencida';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::EnRevision => 'En revisión',
            self::Incompleta => 'Incompleta',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
            self::Vencida => 'Vencida',
        };
    }

    /**
     * Color de la etiqueta (x-ui.badge).
     */
    public function tone(): string
    {
        return match ($this) {
            self::EnRevision, self::Aprobada => 'brand',
            self::Incompleta, self::Rechazada => 'accent',
            self::Borrador, self::Vencida => 'neutral',
        };
    }

    /**
     * Texto del botón de la tarjeta una vez pedida la beca.
     */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Borrador => 'Continuar',
            self::Incompleta => 'Corregir',
            default => 'Ver estado',
        };
    }
}
