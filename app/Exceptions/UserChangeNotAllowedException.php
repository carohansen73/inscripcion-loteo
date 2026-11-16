<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Una regla impide cambiar un usuario desde el panel (cambiarse a uno mismo, dejar al sistema sin superadmin, etc.).
 * El mensaje está pensado para mostrárselo a quien administra.
 */
class UserChangeNotAllowedException extends RuntimeException {}
