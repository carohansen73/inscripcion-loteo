<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Cómo está un paso del formulario: si tiene todos los datos obligatorios y qué documentos
 * obligatorios le faltan. Lo arma App\Services\EnvioService para la pantalla "Revisar y enviar".
 */
final readonly class ResumenDePaso
{
    /**
     * @param  string  $clave  la del paso (ej. 'identidad'), la misma que usa PasosService
     * @param  bool  $datosCompletos  tiene cargados todos los datos obligatorios
     * @param  Collection<int, PedidoDeDocumento>  $documentosFaltantes  documentos obligatorios sin subir
     */
    public function __construct(
        public string $clave,
        public bool $datosCompletos,
        public Collection $documentosFaltantes,
    ) {}

    public function estaCompleto(): bool
    {
        return $this->datosCompletos && $this->documentosFaltantes->isEmpty();
    }
}
