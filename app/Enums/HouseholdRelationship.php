<?php

namespace App\Enums;

/**
 * Vínculo de un integrante del grupo familiar con el alumno.
 */
enum HouseholdRelationship: string
{
    case Madre = 'madre';
    case Padre = 'padre';
    case Responsable = 'responsable';
    case Hijo = 'hijo';

    /** Título de la pantalla del paso y de la barra de progreso. */
    public function titulo(): string
    {
        return match ($this) {
            self::Madre => 'Madre o tutora',
            self::Padre => 'Padre o tutor',
            self::Responsable => 'Responsable',
            self::Hijo => 'Hijo',
        };
    }
}
