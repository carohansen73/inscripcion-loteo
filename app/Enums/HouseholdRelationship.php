<?php

namespace App\Enums;

/**
 * Vínculo de un integrante del grupo familiar con el alumno. Una tutora o un tutor se carga como "madre o
 * tutora" o "padre o tutor": no hay un vínculo aparte, así los datos se reutilizan entre las dos becas.
 */
enum HouseholdRelationship: string
{
    case Madre = 'madre';
    case Padre = 'padre';
    case Hijo = 'hijo';

    /**
     * Los que se comparten entre hermanos (todos menos los hijos): madre y padre (o tutora y tutor).
     *
     * @return list<self>
     */
    public static function progenitores(): array
    {
        return [self::Madre, self::Padre];
    }

    /**
     * Texto de cada opción en Transporte, cuando el alumno elige si carga a su madre o a su padre.
     */
    public function enPrimeraPersona(): string
    {
        return match ($this) {
            self::Madre => 'Mi madre o tutora',
            self::Padre => 'Mi padre o tutor',
            self::Hijo => 'Mi hijo o hija',
        };
    }

    /** Título del integrante en las pantallas. */
    public function titulo(): string
    {
        return match ($this) {
            self::Madre => 'Madre o tutora',
            self::Padre => 'Padre o tutor',
            self::Hijo => 'Hijo',
        };
    }
}
