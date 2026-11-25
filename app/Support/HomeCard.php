<?php

namespace App\Support;

use App\Enums\ScholarshipStatus;

/**
 * Es lo que el servicio (HomeCardsService) le entrega a la vista, ya resuelto para q no se rompa por errores de tipeo.
 * Datos ya resueltos de una tarjeta de la home o de "Mi panel". La vista solo los imprime:
 * toda la lógica de estados está en App\Services\HomeCardsService.
 */
final readonly class HomeCard
{
    /**
     * @param  string  $key  `code` de la beca o `follow_up`
     * @param  ?string  $actionUrl  sin URL, el botón se muestra deshabilitado
     * @param  string  $actionMethod  `get` (enlace) o `post` (el botón envía un formulario)
     * @param  ?string  $withdrawUrl  si hay URL, se ofrece "Darme de baja" (DELETE)
     * @param  ?string  $observation  lo que le escribió la Oficina de Becas (qué corregir, o el motivo)
     */
    public function __construct(
        public string $key,
        public ?string $period,
        public ?ScholarshipStatus $status,
        public string $actionLabel,
        public ?string $actionUrl,
        public ?string $note = null,
        public string $actionMethod = 'get',
        public ?string $withdrawUrl = null,
        public ?string $observation = null,
    ) {}

    /**
     * Nombre del componente con la ilustración de la tarjeta: una por beca (y una para el seguimiento), la misma
     * en todos los estados, en resources/views/components/ilustraciones/{clave}.blade.php. Si no existe, null
     * (la tarjeta se dibuja sin ilustración).
     */
    public function ilustracion(): ?string
    {
        $nombre = 'ilustraciones.'.$this->key;

        return view()->exists('components.'.$nombre) ? $nombre : null;
    }
}
