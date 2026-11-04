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
    case Responsable = 'responsable';
    case Extra = 'extra';
}
