<?php

namespace App\Enums;

/**
 * Revisión de un documento subido.
 */
enum DocumentStatus: string
{
    case Pendiente = 'pendiente';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
}
