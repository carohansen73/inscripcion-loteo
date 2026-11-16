<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Una regla impide cambiar un requisito o un tipo de documento desde el panel (eliminar uno que el código necesita, o
 * un tipo que ya se usa). El mensaje está pensado para mostrárselo a quien administra.
 */
class RequirementChangeNotAllowedException extends RuntimeException {}
