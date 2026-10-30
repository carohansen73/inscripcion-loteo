<?php

namespace App\Enums;

/**
 * Motivo por el que madre o padre figura ausente.
 */
enum AbsenceReason: string
{
    case Fallecido = 'fallecido';
    case SinVinculo = 'sin_vinculo';
}
