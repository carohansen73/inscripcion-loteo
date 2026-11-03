<?php

namespace App\Support;

/**
 * Un paso del formulario, ya resuelto para la vista (la barra de progreso solo lo imprime).
 * Los pasos se arman en App\Services\PasosService.
 */
final readonly class Paso
{
    /**
     * @param  string  $clave  identifica el paso (ej. 'identidad'); la pantalla de cada paso dice cuál es el suyo
     * @param  string  $titulo  lo que ve el alumno en la barra de progreso
     * @param  ?string  $url  null si la pantalla de este paso todavía no está hecha
     */
    public function __construct(
        public string $clave,
        public string $titulo,
        public ?string $url,
    ) {}
}
