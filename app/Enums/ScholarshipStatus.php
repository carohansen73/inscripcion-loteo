<?php

namespace App\Enums;

/**
 * Único estado de cada beca pedida en una inscripción (inscription_scholarships.status). Los valores se guardan en español.
 */
enum ScholarshipStatus: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case Incompleta = 'incompleta';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Vencida = 'vencida';
}
