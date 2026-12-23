<?php

namespace App\Enums;

/** Cómo se acreditan los ingresos (pliego, punto 3.8.2). */
enum TipoIngreso: string
{
    case Dependencia = 'dependencia';
    case MonotributoAutonomo = 'monotributo_autonomo';
    case Informal = 'informal';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Dependencia => 'Relación de dependencia',
            self::MonotributoAutonomo => 'Monotributista o autónomo',
            self::Informal => 'Trabajador informal',
        };
    }
}
