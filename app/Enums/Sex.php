<?php

namespace App\Enums;

/**
 * Sexo declarado (people.sex). Se guarda la inicial.
 */
enum Sex: string
{
    case Femenino = 'F';
    case Masculino = 'M';
    case Otro = 'X';

    public function label(): string
    {
        return match ($this) {
            self::Femenino => 'Femenino',
            self::Masculino => 'Masculino',
            self::Otro => 'X',
        };
    }
}
