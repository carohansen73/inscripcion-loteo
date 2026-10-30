<?php

namespace App\Enums;

/**
 * Tipo de evento del historial de una inscripción.
 */
enum InscriptionEventType: string
{
    case CambioDeEstado = 'cambio_de_estado';
    case BecaDecidida = 'beca_decidida';
    case CambiosPedidos = 'cambios_pedidos';
    case DocumentoRevisado = 'documento_revisado';
    case Asignada = 'asignada';
    case EditadaTrasCierre = 'editada_tras_cierre';
    case Nota = 'nota';
}
