<?php

namespace App\Enums;

/**
 * Cuándo se pide un requisito: siempre o solo en la renovación.
 */
enum DocumentAppliesTo: string
{
    case Siempre = 'siempre';
    case Renovacion = 'renovacion';
}
