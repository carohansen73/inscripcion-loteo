<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\User;
use App\Rules\Cuil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatosApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscripcion/datos';

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'cuil' => Cuil::generate('30111222'),
            'nombre' => 'Ana',
            'apellido' => 'Pérez',
            'fecha_nacimiento' => '1990-05-10',
            'nacionalidad' => 'Argentina',
            'estado_civil' => 'soltero',
            'telefono' => '2983456789',
            'calle' => 'Colón',
            'numero' => '123',
            'localidad' => 'Tres Arroyos',
        ], $cambios);
    }

    public function test_guarda_los_datos_y_crea_el_borrador(): void
    {
        Convocatoria::factory()->create();
        $usuario = User::factory()->conDni('30111222')->create();

        $this->actingAs($usuario)->putJson(self::URL, $this->datos())->assertOk();
        $this->actingAs($usuario)->putJson(self::URL, $this->datos(['nombre' => 'Ana María']))->assertOk();

        $this->actingAs($usuario)->getJson(self::URL)->assertJsonPath('data.nombre', 'Ana María');
        $this->assertDatabaseCount('inscripciones', 1);
        $this->assertDatabaseHas('inscripciones', ['estado' => 'borrador']);
    }

    public function test_rechaza_datos_incorrectos(): void
    {
        Convocatoria::factory()->create();
        $usuario = User::factory()->conDni('30111222')->create();

        $this->actingAs($usuario)
            ->putJson(self::URL, $this->datos(['cuil' => '20999999999', 'fecha_nacimiento' => today()->subYears(17)->toDateString()]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cuil', 'fecha_nacimiento']);

        $this->assertDatabaseCount('inscripciones', 0);
    }

    public function test_no_guarda_con_la_inscripcion_cerrada(): void
    {
        Convocatoria::factory()->cerrada()->create();
        $usuario = User::factory()->conDni('30111222')->create();

        $this->actingAs($usuario)->putJson(self::URL, $this->datos())->assertStatus(409);
    }

    public function test_sin_sesion_no_entra(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }
}
