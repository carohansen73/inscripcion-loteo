<?php

namespace App\Enums;

/**
 * Motivo por el que madre o padre figura ausente.
 */
enum AbsenceReason: string
{
    case Fallecido = 'fallecido';
    case SinVinculo = 'sin_vinculo';

    /** Texto para el desplegable del formulario. */
    public function label(): string
    {
        return match ($this) {
            self::Fallecido => 'Falleció',
            self::SinVinculo => 'No tengo vínculo con esa persona',
        };
    }
}
