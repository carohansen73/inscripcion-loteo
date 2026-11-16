<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Una regla impide cambiar una institución desde el panel (eliminar una que tiene inscripciones, unificar con la
 * misma o con una desactivada). El mensaje está pensado para mostrárselo a quien administra.
 */
class InstitutionChangeNotAllowedException extends RuntimeException {}
