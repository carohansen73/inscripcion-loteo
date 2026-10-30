<?php

namespace App\Enums;

/**
 * De quién es un tipo de documento: de la persona (vale siempre) o de la inscripción (se sube cada año).
 */
enum DocumentOwner: string
{
    case Persona = 'persona';
    case Inscripcion = 'inscripcion';
}
