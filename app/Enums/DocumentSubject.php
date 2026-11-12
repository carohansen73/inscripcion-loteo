<?php

namespace App\Enums;

/**
 * A quién se le pide un documento.
 */
enum DocumentSubject: string
{
    case Alumno = 'alumno';
    case Madre = 'madre';
    case Padre = 'padre';
    case Responsable = 'responsable';
    case Hijo = 'hijo';

    /** Texto para las pantallas (por ejemplo, el detalle del panel de administración). */
    public function label(): string
    {
        return match ($this) {
            self::Alumno => 'Alumno',
            self::Madre => 'Madre o tutora',
            self::Padre => 'Padre o tutor',
            self::Responsable => 'Responsable',
            self::Hijo => 'Hijo',
        };
    }
}
