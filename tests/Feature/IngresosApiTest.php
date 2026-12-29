<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngresosApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscripcion/ingresos';

    private function usuarioConBorrador(): User
    {
        $convocatoria = Convocatoria::factory()->create();
        $usuario = User::factory()->create();
        $usuario->persona->inscripciones()->create(['convocatoria_id' => $convocatoria->id]);

        return $usuario;
    }

    public function test_guarda_varios_ingresos_sin_tocar_los_del_grupo(): void
    {
        $usuario = $this->usuarioConBorrador();
        $inscripcion = $usuario->persona->inscripciones()->first();
        $inscripcion->ingresos()->create(['persona_id' => Persona::factory()->create()->id, 'tipo' => 'informal', 'monto_mensual' => 1000]);

        $ingresos = [
            ['tipo' => 'dependencia', 'monto_mensual' => '900.000', 'antiguedad_meses' => '30'],
            ['tipo' => 'informal', 'monto_mensual' => '50000.50', 'antiguedad_meses' => '6'],
        ];

        $this->actingAs($usuario)->putJson(self::URL, ['ingresos' => $ingresos])->assertOk();
        $this->actingAs($usuario)->putJson(self::URL, ['ingresos' => $ingresos])
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.monto_mensual', '900000')
            ->assertJsonPath('data.1.monto_mensual', '50000,50');

        $this->assertDatabaseCount('ingresos', 3);
    }

    public function test_rechaza_una_lista_vacia_o_incompleta(): void
    {
        $usuario = $this->usuarioConBorrador();

        $this->actingAs($usuario)->putJson(self::URL, ['ingresos' => []])->assertJsonValidationErrors(['ingresos']);
        $this->actingAs($usuario)->putJson(self::URL, ['ingresos' => [['tipo' => 'dependencia']]])
            ->assertJsonValidationErrors(['ingresos.0.monto_mensual', 'ingresos.0.antiguedad_meses']);
    }
}
