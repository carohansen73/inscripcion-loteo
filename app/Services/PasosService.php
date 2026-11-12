<?php

namespace App\Services;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Paso;

/**
 * Decide qué pasos tiene el formulario del alumno y arma lo que necesita el marco de cada pantalla
 * (barra de progreso, a dónde va "Guardar y continuar", de qué becas puede darse de baja).
 *
 * Dónde tocar:
 *  - Agregar una pantalla nueva: crear su ruta y poner el nombre de la ruta en $rutasDePasos.
 *    Mientras un paso no tenga ruta, aparece en la barra pero sin enlace.
 *  - Cambiar qué pasos tiene cada beca: PASOS_ESTUDIO y PASOS_TRANSPORTE.
 *
 * Si el alumno pidió las dos becas, el formulario es uno solo y rigen los pasos de Estudio.
 */
class PasosService
{
    /** clave del paso => título */
    private const PASOS_ESTUDIO = [
        'identidad' => 'Tus datos',
        'estudios' => 'Estudios',
        'madre' => 'Madre o tutora',
        'padre' => 'Padre o tutor',
        'extra' => 'Información extra',
        'revisar' => 'Revisar y enviar',
    ];

    private const PASOS_TRANSPORTE = [
        'identidad' => 'Tus datos',
        'estudios' => 'Estudios',
        'responsable' => 'Responsable',
        'revisar' => 'Revisar y enviar',
    ];

    /** clave del paso => nombre de la ruta de su pantalla (solo los que ya están hechos) */
    private array $rutasDePasos = [
        'identidad' => 'inscripcion.identidad',
        'estudios' => 'inscripcion.estudios',
        'madre' => 'inscripcion.madre',
        'padre' => 'inscripcion.padre',
        'responsable' => 'inscripcion.responsable',
        'extra' => 'inscripcion.extra',
        'revisar' => 'inscripcion.revisar',
    ];

    public function __construct(
        private readonly InscriptionService $inscripciones,
        private readonly EnvioService $envio,
    ) {}

    /**
     * Los pasos de la inscripción, según las becas que sigue pidiendo (las retiradas no cuentan).
     *
     * @return list<Paso>
     */
    public function pasosDe(Inscription $inscripcion): array
    {
        $tipoQueRige = $this->inscripciones->tipoQueRige($inscripcion);

        $titulos = $tipoQueRige === ScholarshipType::Estudio ? self::PASOS_ESTUDIO : self::PASOS_TRANSPORTE;

        // Los pasos de familiares (madre, padre, responsable) dependen de la beca y de la edad del alumno:
        // un mayor de edad en Transporte no carga a nadie, así que ese paso no aparece.
        $familiares = $tipoQueRige?->vinculosAPedir($inscripcion->applicant->isMinor()) ?? [];

        $pasos = [];

        foreach ($titulos as $clave => $titulo) {
            $vinculo = HouseholdRelationship::tryFrom($clave);

            if ($vinculo !== null && ! in_array($vinculo, $familiares, true)) {
                continue;
            }

            $ruta = $this->rutasDePasos[$clave] ?? null;

            $pasos[] = new Paso($clave, $titulo, $ruta ? route($ruta) : null);
        }

        return $pasos;
    }

    /**
     * Todo lo que el marco necesita para dibujar la pantalla del paso `$clave`.
     *
     * @return array{pasos: list<Paso>, completos: list<string>, numero: int, urlSiguiente: string, urlSalida: string, bajas: list<array{nombre: string, url: string}>}
     */
    public function marcoDe(User $usuario, string $clave): array
    {
        $inscripcion = $this->inscripciones->currentFor($usuario);
        $pasos = $this->pasosDe($inscripcion);

        $posicion = $this->posicionDe($pasos, $clave);

        return [
            'pasos' => $pasos,
            // Claves de los pasos con todo cargado: la barra de progreso los tilda.
            'completos' => $this->envio->pasosCompletos($inscripcion),
            'numero' => $posicion + 1,
            'urlSiguiente' => $this->urlDelSiguiente($pasos, $posicion),
            'urlSalida' => route('panel'),
            'bajas' => $this->bajasPosibles($inscripcion),
            'observaciones' => $this->observacionesDeCorreccion($inscripcion),
        ];
    }

    /**
     * @param  list<Paso>  $pasos
     */
    private function posicionDe(array $pasos, string $clave): int
    {
        foreach ($pasos as $posicion => $paso) {
            if ($paso->clave === $clave) {
                return $posicion;
            }
        }

        return 0;
    }

    /**
     * El paso que sigue, si ya tiene pantalla. Si no hay siguiente (último paso o pantalla todavía
     * sin hacer), "Guardar y continuar" lleva a Mi panel.
     *
     * @param  list<Paso>  $pasos
     */
    private function urlDelSiguiente(array $pasos, int $posicion): string
    {
        $siguiente = $pasos[$posicion + 1] ?? null;

        return $siguiente?->url ?? route('panel');
    }

    /**
     * Lo que la Oficina de Becas pidió corregir en las becas que están "incompleta": se muestra arriba de
     * cada paso para que el alumno sepa qué falta mientras completa el formulario.
     *
     * @return list<array{nombre: string, texto: string}>
     */
    private function observacionesDeCorreccion(Inscription $inscripcion): array
    {
        $observaciones = [];

        foreach ($inscripcion->scholarships as $becaPedida) {
            if ($becaPedida->status === ScholarshipStatus::Incompleta && $becaPedida->observacionVisible() !== null) {
                $observaciones[] = ['nombre' => $becaPedida->scholarship->name, 'texto' => $becaPedida->observacionVisible()];
            }
        }

        return $observaciones;
    }

    /**
     * Las becas de las que el alumno todavía puede darse de baja (usa la misma ruta que Mi panel).
     *
     * @return list<array{nombre: string, url: string}>
     */
    private function bajasPosibles(Inscription $inscripcion): array
    {
        $bajas = [];

        foreach ($inscripcion->scholarships as $becaPedida) {
            if ($becaPedida->status->canWithdraw()) {
                $bajas[] = [
                    'nombre' => $becaPedida->scholarship->name,
                    'url' => route('inscripciones.destroy', $becaPedida->scholarship->code),
                ];
            }
        }

        return $bajas;
    }
}
