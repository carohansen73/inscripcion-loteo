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

    /**
     * Texto de cada opción en Transporte, cuando el alumno elige quién es su responsable
     * (puede ser su madre, su padre u otra persona).
     */
    public function comoResponsable(): string
    {
        return match ($this) {
            self::Madre => 'Mi madre o tutora',
            self::Padre => 'Mi padre o tutor',
            self::Responsable => 'Otra persona responsable',
            self::Hijo => 'Hijo',
        };
    }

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
