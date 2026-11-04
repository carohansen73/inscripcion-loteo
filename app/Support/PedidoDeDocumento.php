<?php

namespace App\Support;

use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Person;

/**
 * Un documento que hay que subir: qué tipo, de quién y en qué paso. Es una fila del checklist que arma
 * App\Services\DocumentosService (la pantalla solo la imprime).
 */
final readonly class PedidoDeDocumento
{
    /**
     * @param  string  $clave  identifica el pedido ("tipo:sujeto:persona"); es lo que manda la pantalla al subir
     * @param  ?Person  $persona  de quién es el documento (null si todavía no se cargó a esa persona)
     * @param  bool  $habilitado  false mientras no estén guardados los datos de la persona
     * @param  ?Document  $documento  el vigente, si ya se subió
     */
    public function __construct(
        public string $clave,
        public DocumentType $tipo,
        public DocumentSubject $sujeto,
        public FormStep $paso,
        public ?Person $persona,
        public bool $obligatorio,
        public bool $habilitado,
        public ?string $ayuda,
        public ?Document $documento,
    ) {}

    public function estaCompleto(): bool
    {
        return $this->documento !== null;
    }

    /** Copia del pedido con el documento ya subido (o sin él). */
    public function conDocumento(?Document $documento): self
    {
        return new self(
            $this->clave, $this->tipo, $this->sujeto, $this->paso, $this->persona,
            $this->obligatorio, $this->habilitado, $this->ayuda, $documento,
        );
    }

    /** Copia del pedido marcada como obligatoria. */
    public function comoObligatorio(): self
    {
        return new self(
            $this->clave, $this->tipo, $this->sujeto, $this->paso, $this->persona,
            true, $this->habilitado, $this->ayuda, $this->documento,
        );
    }
}
