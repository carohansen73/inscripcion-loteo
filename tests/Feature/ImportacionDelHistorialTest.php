<?php

namespace Tests\Feature;

use App\Enums\ScholarshipType;
use App\Models\ScholarshipHistory;
use App\Services\ImportacionDelHistorialService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Importación del historial del sitio viejo (`becas:importar-historial`): qué año le toca a cada tanda, que solo entren
 * las aprobadas, que se pueda repetir sin duplicar y que el respaldo no lleve domicilios.
 *
 * El sitio viejo es OTRA base de datos: el test crea una base chica de prueba (`..._test_vieja`) con las tres tablas
 * que se leen, solo con las columnas que importan.
 */
class ImportacionDelHistorialTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_VIEJA = 'inscripcion_becas_2026_test_vieja';

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('CREATE DATABASE IF NOT EXISTS '.self::BASE_VIEJA.' CHARACTER SET utf8mb4');

        $conexion = config('database.connections.'.config('database.default'));
        $conexion['database'] = self::BASE_VIEJA;
        config(['database.connections.base_vieja' => $conexion]);
        DB::purge('base_vieja');

        $this->crearTablasDelSitioViejo();
    }

    protected function tearDown(): void
    {
        DB::purge('base_vieja');

        parent::tearDown();
    }

    private function crearTablasDelSitioViejo(): void
    {
        $viejo = Schema::connection('base_vieja');

        foreach (['inscriptions_bkp', 'inscriptions', 'transport_inscriptions'] as $tabla) {
            $viejo->dropIfExists($tabla);
        }

        $comunes = function (Blueprint $tabla) {
            $tabla->unsignedBigInteger('id')->primary();
            $tabla->string('lastname')->nullable();
            $tabla->string('name')->nullable();
            $tabla->string('birthday')->nullable();
            $tabla->string('document_number')->nullable();
            $tabla->string('cuil')->nullable();
            $tabla->string('career')->nullable();
            $tabla->string('establishment')->nullable();
            $tabla->string('establishment_city')->nullable();
            $tabla->string('ticket_price')->nullable();
            $tabla->string('status');
            $tabla->timestamp('updated_at')->nullable();
        };

        $viejo->create('inscriptions_bkp', function (Blueprint $tabla) use ($comunes) {
            $comunes($tabla);
            $tabla->string('inscription_type', 1);
            $tabla->string('career_year')->nullable();
            $tabla->string('occupation')->nullable();
            $tabla->string('income')->nullable();
            $tabla->string('street')->nullable();
            $tabla->string('mother_name')->nullable();
            $tabla->string('mother_income')->nullable();
        });

        $viejo->create('inscriptions', function (Blueprint $tabla) use ($comunes) {
            $comunes($tabla);
            $tabla->string('career_year')->nullable();
        });

        $viejo->create('transport_inscriptions', $comunes);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function backup(int $id, string $dni, string $tipo = 'E', string $estado = 'Aceptada', array $datos = []): void
    {
        DB::connection('base_vieja')->table('inscriptions_bkp')->insert($datos + [
            'id' => $id,
            'document_number' => $dni,
            'inscription_type' => $tipo,
            'status' => $estado,
            'career' => 'Abogacía',
            'updated_at' => '2024-05-01 10:00:00',
        ]);
    }

    private function importar(bool $simular = false): array
    {
        return app(ImportacionDelHistorialService::class)->importar(DB::connection('base_vieja'), $simular);
    }

    public function test_cada_tanda_del_backup_cobro_en_su_anio_y_lo_vigente_cobra_2026(): void
    {
        $this->backup(1, '11111111');
        $this->backup(375, '22222222');
        $this->backup(376, '33333333');
        $this->backup(1216, '44444444');
        $this->backup(1217, '55555555');
        DB::connection('base_vieja')->table('inscriptions')->insert(['id' => 9, 'document_number' => '66666666', 'status' => 'Aceptada']);
        DB::connection('base_vieja')->table('transport_inscriptions')->insert(['id' => 9, 'document_number' => '77777777', 'status' => 'Aceptada']);

        $this->importar();

        $anios = ScholarshipHistory::pluck('year', 'document_number')->all();
        $this->assertSame(
            ['11111111' => 2023, '22222222' => 2023, '33333333' => 2024, '44444444' => 2024, '55555555' => 2025, '66666666' => 2026, '77777777' => 2026],
            $anios,
        );
        $this->assertSame(ScholarshipType::Estudio, ScholarshipHistory::firstWhere('document_number', '66666666')->type);
        $this->assertSame(ScholarshipType::Transporte, ScholarshipHistory::firstWhere('document_number', '77777777')->type);
    }

    public function test_solo_entran_las_aprobadas_y_se_saltean_las_sin_dni(): void
    {
        $this->backup(1, '11111111', estado: 'Rechazada');
        $this->backup(2, '22222222', estado: 'En Proceso');
        $this->backup(3, '33333333');
        $this->backup(4, '');
        $this->backup(5, '   ');

        $resultado = $this->importar();

        $this->assertSame(['33333333'], ScholarshipHistory::pluck('document_number')->all());
        $this->assertSame(3, $resultado['leidas']);
        $this->assertSame(2, $resultado['sin_dni']);
    }

    public function test_el_dni_se_guarda_solo_con_numeros(): void
    {
        $this->backup(1, '12.345.678');

        $this->importar();

        $this->assertSame('12345678', ScholarshipHistory::first()->document_number);
    }

    public function test_si_se_repite_en_la_misma_tanda_se_queda_la_ultima_modificada(): void
    {
        $this->backup(1, '11111111', datos: ['career' => 'Vieja', 'updated_at' => '2023-03-01 10:00:00']);
        $this->backup(2, '11111111', datos: ['career' => 'Nueva', 'updated_at' => '2023-09-01 10:00:00']);
        $this->backup(3, '11111111', datos: ['career' => 'Del medio', 'updated_at' => '2023-05-01 10:00:00']);

        $resultado = $this->importar();

        $this->assertSame(1, ScholarshipHistory::count());
        $this->assertSame('Nueva', ScholarshipHistory::first()->career);
        $this->assertSame(2, $resultado['repetidas']);
    }

    public function test_el_mismo_alumno_en_tandas_distintas_tiene_una_fila_por_anio(): void
    {
        $this->backup(1, '11111111');
        $this->backup(400, '11111111');
        $this->backup(2000, '11111111');
        $this->backup(2001, '11111111', tipo: 'T', datos: ['ticket_price' => '$8.000']);

        $this->importar();

        $this->assertSame([2023, 2024, 2025, 2025], ScholarshipHistory::orderBy('year')->pluck('year')->all());
        $this->assertSame('$8.000', ScholarshipHistory::where('type', 'transport')->first()->ticket_price);
    }

    public function test_repetir_la_importacion_no_duplica(): void
    {
        $this->backup(1, '11111111');

        $this->importar();
        $this->backup(2, '11111111', datos: ['career' => 'Corregida', 'updated_at' => '2024-06-01 10:00:00']);
        $this->importar();

        $this->assertSame(1, ScholarshipHistory::count());
        $this->assertSame('Corregida', ScholarshipHistory::first()->career);
    }

    public function test_simular_no_guarda_nada_pero_cuenta(): void
    {
        $this->backup(1, '11111111');

        $resultado = $this->importar(simular: true);

        $this->assertSame(0, ScholarshipHistory::count());
        $this->assertSame(1, $resultado['a_guardar']);
        $this->assertSame(['2023 study' => 1], $resultado['por_anio_y_tipo']);
    }

    public function test_el_respaldo_guarda_trabajo_e_ingresos_pero_no_domicilios(): void
    {
        $this->backup(1, '11111111', datos: [
            'occupation' => 'Empleada',
            'income' => '300000',
            'street' => 'Calle Falsa',
            'mother_name' => 'Ana',
            'mother_income' => '500000',
        ]);

        $this->importar();

        $respaldo = ScholarshipHistory::first()->backup;
        // MySQL reordena las claves de un JSON: se compara sin importar el orden.
        $this->assertEquals(['ocupacion' => 'Empleada', 'ingreso' => '300000'], $respaldo['alumno']);
        $this->assertEquals(['nombre' => 'Ana', 'ingreso' => '500000'], $respaldo['madre']);
        $this->assertArrayNotHasKey('padre', $respaldo);
        $this->assertStringNotContainsString('Calle Falsa', json_encode($respaldo));
    }

    public function test_las_fechas_invalidas_quedan_vacias(): void
    {
        $this->backup(1, '11111111', datos: ['birthday' => '0000-00-00']);
        $this->backup(2, '22222222', datos: ['birthday' => '2001-04-09']);

        $this->importar();

        $this->assertNull(ScholarshipHistory::firstWhere('document_number', '11111111')->birth_date);
        $this->assertSame('2001-04-09', ScholarshipHistory::firstWhere('document_number', '22222222')->birth_date->toDateString());
    }

    public function test_el_comando_avisa_si_la_base_no_es_la_del_sitio_viejo(): void
    {
        DB::statement('CREATE DATABASE IF NOT EXISTS inscripcion_becas_2026_test_vacia');

        $this->artisan('becas:importar-historial', ['base' => 'inscripcion_becas_2026_test_vacia'])
            ->expectsOutputToContain('no está la tabla')
            ->assertFailed();
    }

    public function test_el_comando_importa_y_muestra_el_resumen(): void
    {
        $this->backup(1, '11111111');

        $this->artisan('becas:importar-historial', ['base' => self::BASE_VIEJA])
            ->expectsOutputToContain('1 filas guardadas')
            ->assertSuccessful();

        $this->assertSame(1, ScholarshipHistory::count());
    }
}
