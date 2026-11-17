<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Un cambio sobre una persona que las reglas no permiten (por ejemplo, corregir a quien tiene cuenta propia). El mensaje
 * es para mostrarle a quien administra. Lo lanza `GestionDePersonasService`.
 */
class PersonChangeNotAllowedException extends RuntimeException {}
