<?php

namespace App\Enums;

/**
 * A quién se le pide un documento.
 */
enum DocumentSubject: string
{
    case Alumno = 'alumno';
    case Madre = 'madre';
    case Padre = 'padre';
    case Responsable = 'responsable';
    case Hijo = 'hijo';
}
