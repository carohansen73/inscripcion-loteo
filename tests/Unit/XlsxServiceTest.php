<?php

namespace Tests\Unit;

use App\Services\XlsxService;
use Tests\Concerns\LeeExcel;
use Tests\TestCase;
use ZipArchive;

/**
 * El archivo de Excel que arma XlsxService: títulos y filas como texto, títulos en negrita, primera fila fija y
 * filtro en cada columna.
 */
class XlsxServiceTest extends TestCase
{
    use LeeExcel;

    /**
     * @param  list<list<string>>  $filas
     */
    private function generar(array $filas): string
    {
        $respuesta = app(XlsxService::class)->descargar('prueba.xlsx', ['DNI', 'Nombre'], $filas);

        ob_start();
        $respuesta->sendContent();

        return (string) ob_get_clean();
    }

    public function test_los_numeros_y_las_formulas_quedan_como_texto(): void
    {
        $filas = $this->leerExcel($this->generar([['00123456', '=SUMA(1;1)'], ['30111222', 'Ana']]));

        $this->assertSame([
            ['DNI' => '00123456', 'Nombre' => '=SUMA(1;1)'],
            ['DNI' => '30111222', 'Nombre' => 'Ana'],
        ], $filas);
    }

    public function test_sin_filas_queda_solo_con_los_titulos(): void
    {
        $this->assertSame([], $this->leerExcel($this->generar([])));
    }

    public function test_la_hoja_tiene_filtro_fila_fija_y_titulos_en_negrita(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($ruta, $this->generar([['1', 'Ana'], ['2', 'Luis']]));

        $zip = new ZipArchive;
        $zip->open($ruta);
        $hoja = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $estilos = (string) $zip->getFromName('xl/styles.xml');
        $zip->close();
        unlink($ruta);

        $this->assertStringContainsString('<autoFilter ref="A1:B3"', $hoja);
        $this->assertStringContainsString('<pane', $hoja);
        $this->assertStringContainsString('<b', $estilos);
    }
}
