<?php

namespace App\Console\Commands;

use App\Models\Inscription;
use App\Services\LimpiezaDeBajaService;
use Illuminate\Console\Command;

/**
 * Aplica la limpieza de las bajas (ver `LimpiezaDeBajaService`) a las inscripciones que se dieron de baja ANTES de que
 * existiera: borra sus archivos, familia y datos. Hay que correrlo una sola vez, al publicar esa versión; repetirlo
 * no hace daño.
 *
 *   php artisan becas:limpiar-bajas
 *
 * Dónde tocar: qué se borra, en `LimpiezaDeBajaService`; este comando solo recorre las inscripciones eliminadas.
 */
class LimpiarBajas extends Command
{
    protected $signature = 'becas:limpiar-bajas';

    protected $description = 'Borra los datos y archivos de las inscripciones que ya se dieron de baja';

    public function handle(LimpiezaDeBajaService $limpieza): int
    {
        $cantidad = 0;

        Inscription::onlyTrashed()->orderBy('id')->each(function (Inscription $inscripcion) use ($limpieza, &$cantidad) {
            $limpieza->limpiar($inscripcion);
            $cantidad++;
        });

        $this->info("Inscripciones de baja limpiadas: {$cantidad}.");

        return self::SUCCESS;
    }
}
