<?php

namespace App\Support;

use App\Enums\DocumentSubject;
use App\Models\Person;

/**
 * Una de las personas que pueden ser titulares de la cuenta de cobro: el alumno, su madre o su padre
 * (o tutora o tutor). Lo arma `CuentaDeCobroService::titulares`.
 *
 * `persona` es null si todavía no está cargada en la inscripción (por ejemplo, un alumno mayor de Transporte
 * que quiere cobrar en la cuenta de su madre): en ese caso se le piden sus datos al cargar la cuenta.
 * `faltan` son los datos que hay que pedir para poder guardar la cuenta (los que la persona no tiene todavía).
 */
final readonly class TitularPosible
{
    /**
     * @param  list<string>  $faltan  claves de `CuentaDeCobroService::DATOS_DEL_TITULAR`
     */
    public function __construct(
        public DocumentSubject $clave,
        public string $etiqueta,
        public ?Person $persona,
        public array $faltan,
    ) {}
}
