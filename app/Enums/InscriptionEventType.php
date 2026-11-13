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
    case EditadaTrasCierre = 'editada_tras_cierre';
    case InscripcionCreada = 'inscripcion_creada';
    case InscripcionRestaurada = 'inscripcion_restaurada';
    case InscripcionEliminada = 'inscripcion_eliminada';
    case BecaAgregada = 'beca_agregada';
    case BecaRetirada = 'beca_retirada';
    case CuentaCargada = 'cuenta_cargada';
    case CuentaConsultada = 'cuenta_consultada';
    case CuentaVerificada = 'cuenta_verificada';
    case CuentaRechazada = 'cuenta_rechazada';

    /** Texto para el historial que se muestra en pantalla. */
    public function label(): string
    {
        return match ($this) {
            self::CambioDeEstado => 'Cambio de estado',
            self::BecaDecidida => 'Beca decidida',
            self::CambiosPedidos => 'Cambios pedidos',
            self::DocumentoRevisado => 'Documento revisado',
            self::EditadaTrasCierre => 'Editada tras el cierre',
            self::InscripcionCreada => 'Inscripción creada',
            self::InscripcionRestaurada => 'Inscripción restaurada',
            self::InscripcionEliminada => 'Inscripción eliminada',
            self::BecaAgregada => 'Beca agregada',
            self::BecaRetirada => 'Beca retirada',
            self::CuentaCargada => 'Cuenta de cobro cargada',
            self::CuentaConsultada => 'Cuenta de cobro consultada',
            self::CuentaVerificada => 'Cuenta de cobro verificada',
            self::CuentaRechazada => 'Cuenta de cobro rechazada',
        };
    }
}
