<?php

namespace App\Enums;

/**
 * Vivienda del alumno (inscriptions.housing). Solo la pide la beca de Estudio.
 * Para agregar una opción nueva alcanza con sumar un caso acá: no hace falta migrar.
 */
enum Housing: string
{
    case Alquila = 'alquila';
    case Propia = 'propia';

    /** Texto para el desplegable del formulario. */
    public function label(): string
    {
        return match ($this) {
            self::Alquila => 'Alquila',
            self::Propia => 'Propia',
        };
    }
}
