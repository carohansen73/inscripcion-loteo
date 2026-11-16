<?php

namespace App\Enums;

/**
 * Pasos del formulario del alumno donde se puede pedir un documento (`document_requirements.step`).
 * Los valores son las mismas claves que usa PasosService para la barra de progreso.
 *
 * Un requisito sin paso (null) no se pide en el formulario de inscripción: es el seguimiento de mitad de año.
 */
enum FormStep: string
{
    case Identidad = 'identidad';
    case Estudios = 'estudios';
    case Madre = 'madre';
    case Padre = 'padre';
    case Progenitor = 'progenitor';
    case Extra = 'extra';

    /** El nombre del paso como lo ve el alumno (el mismo de la barra de progreso). */
    public function label(): string
    {
        return match ($this) {
            self::Identidad => 'Tus datos',
            self::Estudios => 'Estudios',
            self::Madre => 'Madre o tutora',
            self::Padre => 'Padre o tutor',
            self::Progenitor => 'Madre, padre o tutor',
            self::Extra => 'Información extra',
        };
    }
}
