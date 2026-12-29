<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\User;
use App\Rules\Cuil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrupoFamiliarApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscripcion/grupo-familiar';

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $convocatoria = Convocatoria::factory()->create();
        $this->usuario = User::factory()->conDni('30111222')->create();
        $this->usuario->persona->inscripciones()->create(['convocatoria_id' => $convocatoria->id]);
    }

    private function integrante(string $dni, array $cambios = []): array
    {
        return array_merge([
            'vinculo' => 'pareja',
            'dni' => $dni,
            'cuil' => Cuil::generate($dni),
            'nombre' => 'Juan',
            'apellido' => 'Gómez',
            'fecha_nacimiento' => '1990-05-10',
            'nacionalidad' => 'Argentina',
            'estado_civil' => 'soltero',
            'telefono' => '2983456789',
            'aporta_ingresos' => false,
        ], $cambios);
    }

    private function guardar(array $integrantes)
    {
        return $this->actingAs($this->usuario)->putJson(self::URL, ['integrantes' => $integrantes]);
    }

    public function test_agrega_y_quita_integrantes_con_sus_ingresos(): void
    {
        $conIngresos = ['aporta_ingresos' => true, 'ingresos' => [
            ['tipo' => 'dependencia', 'monto_mensual' => '350.000,50', 'antiguedad_meses' => '12'],
            ['tipo' => 'informal', 'monto_mensual' => '80000', 'antiguedad_meses' => '3'],
        ]];

        $this->guardar([$this->integrante('31222333', $conIngresos)])
            ->assertOk()
            ->assertJsonPath('data.0.ingresos.0.monto_mensual', '350000,50')
            ->assertJsonCount(2, 'data.0.ingresos');
        $this->assertDatabaseHas('ingresos', ['monto_mensual' => 350000.50]);

        $this->guardar([])->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('integrantes', 0);
        $this->assertDatabaseCount('ingresos', 0);
        $this->assertDatabaseMissing('personas', ['dni' => '31222333']);
    }

    public function test_marca_las_dos_inscripciones_si_una_integrante_arma_la_suya(): void
    {
        $this->guardar([$this->integrante('31222333', ['vinculo' => 'hijo'])])->assertOk();

        $hija = User::factory()->create();
        $hija->persona()->delete();
        Persona::where('dni', '31222333')->first()->usuario()->associate($hija)->save();

        $this->actingAs($hija->fresh())->putJson('/api/inscripcion/datos', $this->integrante('31222333', ['calle' => 'Colón', 'numero' => '1', 'localidad' => 'Tres Arroyos']))->assertOk();

        $this->assertSame(2, Inscripcion::where('revisar_duplicado', true)->count());

        // Quitarla del grupo no borra a alguien con cuenta.
        $this->guardar([])->assertOk();
        $this->assertDatabaseHas('personas', ['dni' => '31222333']);
    }

    public function test_marca_el_campo_del_integrante_que_esta_mal(): void
    {
        $this->guardar([$this->integrante('31222333'), $this->integrante('30111222', ['vinculo' => 'hijo'])])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['integrantes.1.dni']);
    }

    public function test_no_pisa_los_datos_de_otra_persona_con_cuenta(): void
    {
        $otro = User::factory()->conDni('32333444')->create();
        $otro->persona()->update(['nombre' => 'Original', 'fecha_nacimiento' => '1985-01-01']);

        $this->guardar([$this->integrante('32333444')])->assertStatus(422);
        $this->guardar([$this->integrante('32333444', ['fecha_nacimiento' => '1985-01-01'])])->assertOk();

        $this->assertSame('Original', Persona::where('dni', '32333444')->value('nombre'));
    }

    public function test_sin_el_paso_de_datos_no_guarda(): void
    {
        $this->usuario = User::factory()->create();

        $this->guardar([])->assertStatus(409);
    }
}
