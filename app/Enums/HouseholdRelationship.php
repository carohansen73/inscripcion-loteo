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
}
