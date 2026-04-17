<?php

namespace App\Enums;

class ScholarshipStatus
{
    const EN_PROCESO = 'EN_PROCESO';
    const REVISION_PENDIENTE = 'REVISION_PENDIENTE';
    const INCOMPLETA = 'INCOMPLETA';
    const ACTUALIZADA = 'ACTUALIZADA';
    const RECHAZADA = 'RECHAZADA';
    const ACEPTADA = 'ACEPTADA';

    public static function all()
    {
        return [
            self::EN_PROCESO,
            self::REVISION_PENDIENTE,
            self::INCOMPLETA,
            self::ACTUALIZADA,
            self::RECHAZADA,
            self::ACEPTADA,
        ];
    }

    public static function labels()
    {
        return [
            self::EN_PROCESO => 'En proceso',
            self::REVISION_PENDIENTE => 'Revisión pendiente',
            self::INCOMPLETA => 'Incompleta',
            self::ACTUALIZADA => 'Actualizada',
            self::RECHAZADA => 'Rechazada',
            self::ACEPTADA => 'Aceptada',
        ];
    }
}
