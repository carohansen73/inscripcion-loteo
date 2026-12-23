<?php

namespace App\Enums;

enum EstadoCivil: string
{
    case Soltero = 'soltero';
    case Casado = 'casado';
    case Viudo = 'viudo';
    case Concubinato = 'concubinato';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Soltero => 'Soltero/a',
            self::Casado => 'Casado/a',
            self::Viudo => 'Viudo/a',
            self::Concubinato => 'Concubinato',
        };
    }
}
