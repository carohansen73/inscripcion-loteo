<?php

namespace App\Enums;

/**
 * Etapa en la que se pide un documento.
 */
enum DocumentStage: string
{
    case Inscripcion = 'inscripcion';
    case Seguimiento = 'seguimiento';
}
