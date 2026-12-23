<?php

namespace App\Enums;

/** Vínculo de un integrante con el solicitante (pliego, punto 3.6 y 3.7). */
enum Vinculo: string
{
    case Pareja = 'pareja';
    case Hijo = 'hijo';
    case PadreMadre = 'padre_madre';
    case Hermano = 'hermano';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pareja => 'Pareja',
            self::Hijo => 'Hijo/a',
            self::PadreMadre => 'Padre / madre',
            self::Hermano => 'Hermano/a',
        };
    }
}
