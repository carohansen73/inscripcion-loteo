<?php

namespace App\Enums;

/**
 * Estado civil (people.marital_status). Los valores se guardan en español.
 */
enum MaritalStatus: string
{
    case Soltero = 'soltero';
    case Casado = 'casado';
    case Concubinato = 'concubinato';
    case Divorciado = 'divorciado';
    case Viudo = 'viudo';

    public function label(): string
    {
        return match ($this) {
            self::Soltero => 'Soltera/o',
            self::Casado => 'Casada/o',
            self::Concubinato => 'Concubinato',
            self::Divorciado => 'Divorciada/o',
            self::Viudo => 'Viuda/o',
        };
    }
}
