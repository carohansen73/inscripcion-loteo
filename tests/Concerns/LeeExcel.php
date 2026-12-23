<?php

namespace Tests\Concerns;

use OpenSpout\Reader\XLSX\Reader;

/**
 * Ayuda para los tests de las exportaciones en Excel: guarda el archivo descargado en un temporal y lo lee de vuelta,
 * como lo abriría Excel. Devuelve una lista de filas, cada una con los títulos como claves.
 */
trait LeeExcel
{
    /**
     * @return list<array<string, string>>
     */
    private function leerExcel(string $contenido): array
    {
        $this->assertStringStartsWith('PK', $contenido, 'un .xlsx es un zip');

        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($ruta, $contenido);

        $lector = new Reader;
        $lector->open($ruta);

        $titulos = [];
        $filas = [];

        foreach ($lector->getSheetIterator() as $hoja) {
            foreach ($hoja->getRowIterator() as $numero => $fila) {
                $valores = array_map(fn ($valor) => (string) $valor, $fila->toArray());

                if ($numero === 1) {
                    $titulos = $valores;

                    continue;
                }

                $filas[] = array_combine($titulos, array_pad($valores, count($titulos), ''));
            }
        }

        $lector->close();
        unlink($ruta);

        return $filas;
    }
}
