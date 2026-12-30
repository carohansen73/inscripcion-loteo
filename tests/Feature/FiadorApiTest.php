<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\User;
use App\Rules\Cuil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiadorApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscripcion/fiador';

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $convocatoria = Convocatoria::factory()->create();
        $this->usuario = User::factory()->conDni('30111222')->create();
        $this->usuario->persona->inscripciones()->create(['convocatoria_id' => $convocatoria->id]);
    }

    private function fiador(string $dni): array
    {
        return [
            'dni' => $dni,
            'cuil' => Cuil::generate($dni),
            'nombre' => 'Rosa',
            'apellido' => 'Díaz',
            'fecha_nacimiento' => '1980-02-01',
            'nacionalidad' => 'Argentina',
            'estado_civil' => 'casado',
            'telefono' => '2983456789',
            'calle' => 'Colón',
            'numero' => '50',
            'localidad' => 'Tres Arroyos',
            'ingresos' => [['tipo' => 'dependencia', 'monto_mensual' => '900000', 'antiguedad_meses' => '40']],
        ];
    }

    public function test_guarda_el_fiador_y_al_cambiarlo_borra_al_anterior(): void
    {
        $this->actingAs($this->usuario)->putJson(self::URL, $this->fiador('27111222'))->assertOk();
        $this->actingAs($this->usuario)->putJson(self::URL, $this->fiador('28111222'))
            ->assertOk()
            ->assertJsonPath('data.dni', '28111222')
            ->assertJsonCount(1, 'data.ingresos');

        $this->assertDatabaseMissing('personas', ['dni' => '27111222']);
        $this->assertDatabaseCount('ingresos', 1);
    }

    public function test_el_fiador_no_puede_ser_quien_se_inscribe(): void
    {
        $this->actingAs($this->usuario)->putJson(self::URL, $this->fiador('30111222'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dni']);
    }
}
