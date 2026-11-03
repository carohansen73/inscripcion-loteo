<?php

namespace Tests\Feature\Api;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API del paso "Extra" (Estudio): GET y PUT /api/inscription/extra.
 */
class ExtraApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscription/extra';

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Call::factory()->create();
        $this->usuario = User::factory()->withDni('30111222')->create();
    }

    private function pedirBeca(string $tipo, ?User $usuario = null): InscriptionScholarship
    {
        $beca = Scholarship::firstWhere('code', $tipo) ?? Scholarship::factory()->$tipo()->create();

        return app(InscriptionService::class)->enroll($usuario ?? $this->usuario, $beca);
    }

    private function inscripcion(?User $usuario = null): Inscription
    {
        return ($usuario ?? $this->usuario)->person->inscriptions()->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'housing' => 'alquila',
            'has_vehicle' => 0,
            'occupation' => 'Repositor',
            'declared_income' => '180000',
            ...$cambios,
        ];
    }

    /* ------------------------------ Acceso ------------------------------ */

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->putJson(self::URL, $this->datos())->assertUnauthorized();
    }

    public function test_sin_inscripcion_responde_403(): void
    {
        $this->actingAs($this->usuario)->getJson(self::URL)->assertForbidden();
        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())->assertForbidden();
    }

    public function test_transporte_solo_no_tiene_este_paso(): void
    {
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)->getJson(self::URL)->assertForbidden();
        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())->assertForbidden();

        $this->assertNull($this->inscripcion()->housing);
    }

    public function test_con_las_dos_becas_rige_estudio_y_si_hay_paso(): void
    {
        $this->pedirBeca('transport');
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())->assertOk();
    }

    public function test_no_se_puede_editar_en_revision_ni_con_la_beca_retirada(): void
    {
        foreach ([ScholarshipStatus::EnRevision, ScholarshipStatus::Aprobada, ScholarshipStatus::Retirada] as $estado) {
            $this->pedirBeca('study')->forceFill(['status' => $estado])->save();

            $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())->assertForbidden();
        }
    }

    public function test_cada_alumno_guarda_solo_en_su_propia_inscripcion(): void
    {
        $this->pedirBeca('study');
        $otro = User::factory()->withDni('30999888')->create();
        $this->pedirBeca('study', $otro);

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())->assertOk();

        $this->assertNull($this->inscripcion($otro)->housing);
    }

    /* ------------------------------ GET ------------------------------ */

    public function test_sin_nada_cargado_devuelve_todo_vacio(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->getJson(self::URL)
            ->assertOk()
            ->assertExactJson(['data' => [
                'housing' => null,
                'has_vehicle' => null,
                'occupation' => null,
                'declared_income' => null,
            ]]);
    }

    public function test_devuelve_lo_ya_cargado(): void
    {
        $this->pedirBeca('study');
        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['has_vehicle' => 1, 'housing' => 'propia']))->assertOk();

        $this->actingAs($this->usuario)->getJson(self::URL)
            ->assertOk()
            ->assertExactJson(['data' => [
                'housing' => 'propia',
                'has_vehicle' => 1,
                'occupation' => 'Repositor',
                'declared_income' => '180000.00',
            ]]);
    }

    /* ------------------------------ PUT ------------------------------ */

    public function test_guarda_vivienda_vehiculo_ocupacion_e_ingresos(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())->assertOk();

        $this->assertDatabaseHas('inscriptions', [
            'id' => $this->inscripcion()->id,
            'housing' => 'alquila',
            'has_vehicle' => false,
            'occupation' => 'Repositor',
            'declared_income' => '180000.00',
        ]);
    }

    public function test_no_tener_vehiculo_es_una_respuesta_valida(): void
    {
        $this->pedirBeca('study');

        foreach ([0, '0', false] as $respuesta) {
            $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['has_vehicle' => $respuesta]))->assertOk();
        }
    }

    public function test_los_ingresos_aceptan_coma_y_cero(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['declared_income' => '150000,50']))->assertOk();
        $this->assertSame('150000.50', $this->inscripcion()->declared_income);

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['declared_income' => '0']))->assertOk();
        $this->assertSame('0.00', $this->inscripcion()->declared_income);
    }

    public function test_exige_todos_los_campos(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['housing', 'has_vehicle', 'occupation', 'declared_income']);
    }

    public function test_rechaza_valores_invalidos(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->putJson(self::URL, $this->datos(['housing' => 'castillo', 'has_vehicle' => 'tal vez', 'declared_income' => 'mucho']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['housing', 'has_vehicle', 'declared_income']);

        $this->actingAs($this->usuario)
            ->putJson(self::URL, $this->datos(['declared_income' => '-5']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['declared_income']);
    }

    public function test_guardar_dos_veces_actualiza_sin_duplicar(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())->assertOk();
        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['occupation' => 'Docente']))->assertOk();

        $this->assertSame(1, Inscription::count());
        $this->assertSame('Docente', $this->inscripcion()->occupation);
    }
}
