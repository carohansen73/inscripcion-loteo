<?php

namespace App\Enums;

/**
 * Los "casilleros" del formulario donde el alumno carga a un familiar: uno por pantalla.
 *
 * No es lo mismo que el vínculo que queda guardado (`HouseholdRelationship`): Estudio tiene un casillero
 * para la madre y otro para el padre (el vínculo es fijo), pero Transporte tiene UN solo casillero,
 * `Progenitor`, donde el alumno menor elige si carga a su madre o a su padre. Se guarda con ese vínculo,
 * así los mismos datos sirven después si también se inscribe en Estudio.
 *
 * Los valores son las mismas claves que usan los pasos del formulario (`FormStep`) y las URLs.
 */
enum FamilySlot: string
{
    case Madre = 'madre';
    case Padre = 'padre';
    case Progenitor = 'progenitor';

    /**
     * El vínculo que se guarda en este casillero, o null si lo elige el alumno (`Progenitor`).
     */
    public function vinculoFijo(): ?HouseholdRelationship
    {
        return match ($this) {
            self::Madre => HouseholdRelationship::Madre,
            self::Padre => HouseholdRelationship::Padre,
            self::Progenitor => null,
        };
    }

    /**
     * Los vínculos que puede tener lo que se carga en este casillero.
     *
     * @return list<HouseholdRelationship>
     */
    public function vinculosPosibles(): array
    {
        return match ($this) {
            self::Madre => [HouseholdRelationship::Madre],
            self::Padre => [HouseholdRelationship::Padre],
            self::Progenitor => [HouseholdRelationship::Madre, HouseholdRelationship::Padre],
        };
    }

    /** Título de la pantalla del paso y de la barra de progreso. */
    public function titulo(): string
    {
        return match ($this) {
            self::Madre => 'Madre o tutora',
            self::Padre => 'Padre o tutor',
            self::Progenitor => 'Madre, padre o tutor',
        };
    }
}
