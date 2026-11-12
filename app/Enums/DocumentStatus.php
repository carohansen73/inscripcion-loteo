<?php

namespace App\Enums;

/**
 * Revisión de un documento subido por parte de la administración.
 */
enum DocumentStatus: string
{
    case Pendiente = 'pendiente';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Sin revisar',
            self::Aprobado => 'Aprobado',
            self::Rechazado => 'Rechazado',
        };
    }

    /**
     * Color de la etiqueta (x-ui.badge).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pendiente => 'neutral',
            self::Aprobado => 'brand',
            self::Rechazado => 'accent',
        };
    }
}
