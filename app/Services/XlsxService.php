<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Arma las descargas en Excel (.xlsx) del panel de administración. Es la hermana de `CsvService`: recibe lo mismo
 * (nombre, títulos y filas de textos) y devuelve el archivo listo. Los títulos van en negrita con fondo, la primera
 * fila queda fija arriba, cada columna tiene filtro y un ancho razonable.
 *
 * Toda celda se escribe como TEXTO, a propósito: el DNI, el CUIL y el teléfono no se convierten en números (no
 * pierden ceros ni se ven como 3,0E+7), y un texto que empiece con `=` no se ejecuta como fórmula.
 *
 * Dónde tocar: el aspecto (negrita, anchos, filtros), en `descargar()`.
 */
class XlsxService
{
    private const ANCHO_MINIMO = 12;

    private const ANCHO_MAXIMO = 40;

    /**
     * La respuesta de descarga: primero los títulos y después cada fila (sin cargar todo en memoria).
     *
     * @param  list<string>  $cabeceras
     * @param  iterable<int, list<string>>  $filas
     */
    public function descargar(string $nombre, array $cabeceras, iterable $filas, string $hoja = 'Datos'): StreamedResponse
    {
        return response()->streamDownload(function () use ($cabeceras, $filas, $hoja) {
            $opciones = new Options;

            foreach ($cabeceras as $indice => $titulo) {
                $opciones->setColumnWidth($this->anchoPara($titulo), $indice + 1);
            }

            $escritor = new Writer($opciones);
            $escritor->openToFile('php://output');

            $pagina = $escritor->getCurrentSheet();
            $pagina->setName($hoja);
            $pagina->setSheetView(new SheetView(freezeRow: 2));

            $estiloTitulos = new Style(fontBold: true, backgroundColor: 'E2E8F0');
            $escritor->addRow(new Row(array_map(fn (string $titulo) => new StringCell($titulo, $estiloTitulos), $cabeceras)));

            $cantidad = 0;

            foreach ($filas as $fila) {
                $escritor->addRow(new Row(array_map(fn (string $valor) => new StringCell($valor, null), $fila)));
                $cantidad++;
            }

            // El filtro cubre los títulos y todas las filas escritas (con una sola fila de títulos, no hace falta nada más).
            $pagina->setAutoFilter(new AutoFilter(0, 1, count($cabeceras) - 1, $cantidad + 1));

            $escritor->close();
        }, $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Un ancho que alcance para el título y para los datos más comunes (en caracteres). */
    private function anchoPara(string $titulo): float
    {
        return (float) min(self::ANCHO_MAXIMO, max(self::ANCHO_MINIMO, mb_strlen($titulo) + 4));
    }
}
