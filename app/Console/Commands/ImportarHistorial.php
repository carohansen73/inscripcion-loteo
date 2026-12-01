<?php

namespace App\Console\Commands;

use App\Services\ImportacionDelHistorialService;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pasa las becas aprobadas del sitio viejo al historial del sitio nuevo (`scholarship_history`). Se corre una sola vez
 * (se puede repetir: no duplica) con la base vieja cargada en el mismo servidor de MySQL que la nueva:
 *
 *   php artisan becas:importar-historial becas --simular     (solo cuenta, no guarda nada)
 *   php artisan becas:importar-historial becas               (guarda)
 *
 * `becas` es el nombre de la base del sitio viejo. Usa el mismo usuario y clave que el sitio nuevo, que tiene que poder
 * leer esa base. La lógica (qué año le toca a cada fila, qué se guarda) está en `ImportacionDelHistorialService`; este
 * comando solo conecta con la base vieja y muestra el resultado.
 */
class ImportarHistorial extends Command
{
    protected $signature = 'becas:importar-historial
        {base : Nombre de la base de datos del sitio viejo}
        {--simular : Solo muestra cuántas filas se importarían, sin guardar nada}';

    protected $description = 'Importa al historial las becas aprobadas del sitio viejo (2023 a 2026)';

    private const TABLAS_DEL_SITIO_VIEJO = ['inscriptions_bkp', 'inscriptions', 'transport_inscriptions'];

    public function handle(ImportacionDelHistorialService $importacion): int
    {
        $base = (string) $this->argument('base');

        // Misma conexión que el sitio nuevo, pero apuntando a la base vieja.
        $configuracion = config('database.connections.'.config('database.default'));
        $configuracion['database'] = $base;
        config(['database.connections.base_vieja' => $configuracion]);
        DB::purge('base_vieja');

        try {
            $faltante = $this->tablaQueFalta();
        } catch (QueryException) {
            $this->error("No se pudo abrir la base \"{$base}\". Revisá el nombre y que el usuario del sitio tenga permiso para leerla.");

            return self::FAILURE;
        }

        if ($faltante !== null) {
            $this->error("En la base \"{$base}\" no está la tabla: {$faltante}. ¿Es la base del sitio viejo?");

            return self::FAILURE;
        }

        $simular = (bool) $this->option('simular');
        $resultado = $importacion->importar(DB::connection('base_vieja'), $simular);

        $this->table(
            ['Año y beca', 'Filas'],
            collect($resultado['por_anio_y_tipo'])->map(fn (int $cantidad, string $nombre) => [$nombre, $cantidad])->values()->all(),
        );

        $this->line("Aprobadas leídas: {$resultado['leidas']}");
        $this->line("Sin DNI (se saltean): {$resultado['sin_dni']}");
        $this->line("Repetidas dentro del mismo año (se queda la última): {$resultado['repetidas']}");
        $this->info($simular
            ? "Simulación: se guardarían {$resultado['a_guardar']} filas. No se guardó nada."
            : "Listo: {$resultado['a_guardar']} filas guardadas en el historial.");

        return self::SUCCESS;
    }

    /**
     * El nombre de la primera tabla del sitio viejo que no existe en esa base, o null si están todas.
     */
    private function tablaQueFalta(): ?string
    {
        foreach (self::TABLAS_DEL_SITIO_VIEJO as $tabla) {
            if (! Schema::connection('base_vieja')->hasTable($tabla)) {
                return $tabla;
            }
        }

        return null;
    }
}
