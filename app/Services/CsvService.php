<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Arma las descargas CSV del panel de administración (las que se abren con Excel). Todas las exportaciones pasan
 * por acá para que lleven el mismo formato: UTF-8 con BOM (Excel lee bien las tildes) y separador `;` (el que usa
 * Excel en español).
 *
 * Dónde tocar: el formato del archivo, en `descargar()`; el cuidado contra fórmulas, en `texto()`.
 */
class CsvService
{
    /**
     * La respuesta de descarga: primero las cabeceras y después cada fila (sin cargar todo en memoria).
     *
     * @param  list<string>  $cabeceras
     * @param  iterable<int, list<string>>  $filas
     */
    public function descargar(string $nombre, array $cabeceras, iterable $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($cabeceras, $filas) {
            $salida = fopen('php://output', 'w');

            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $cabeceras, ';', '"', '');

            foreach ($filas as $fila) {
                fputcsv($salida, array_map(fn (string $valor) => $this->texto($valor), $fila), ';', '"', '');
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Todas las celdas pasan por acá (los nombres y motivos los escribe una persona): si empiezan con =, +, - o @
     * Excel las tomaría como una fórmula, así que se les antepone un apóstrofe.
     */
    private function texto(?string $texto): string
    {
        $texto = (string) $texto;

        return $texto !== '' && str_contains("=+-@\t\r", $texto[0]) ? "'".$texto : $texto;
    }
}
