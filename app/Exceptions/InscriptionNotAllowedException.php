<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Una regla de negocio impide inscribirse (convocatoria cerrada, beca inactiva, etc.).
 * El mensaje está pensado para mostrárselo al alumno.
 */
class InscriptionNotAllowedException extends RuntimeException {}
