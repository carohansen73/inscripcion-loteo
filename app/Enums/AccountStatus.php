<?php

namespace App\Enums;

/**
 * Revisión de una cuenta de cobro por parte de la administración: alguien compara el CBU escrito con la imagen
 * que subió el alumno. Solo las cuentas verificadas se tienen que pasar al sistema de subsidios.
 */
enum AccountStatus: string
{
    case Pendiente = 'pendiente';
    case Verificada = 'verificada';
    case Rechazada = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Sin revisar',
            self::Verificada => 'Verificada',
            self::Rechazada => 'Rechazada',
        };
    }

    /**
     * Color de la etiqueta (x-ui.badge).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pendiente => 'neutral',
            self::Verificada => 'brand',
            self::Rechazada => 'accent',
        };
    }
}
