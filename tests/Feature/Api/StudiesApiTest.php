<?php

namespace Tests\Feature\Api;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Institution;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API del paso "Estudios": GET /api/inscription/studies y PUT /api/inscription/studies.
 */
class StudiesApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscription/studies';

    private Call $convocatoria;

    private User $usuario;

    private Institution $institucion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->convocatoria = Call::factory()->create();
        $this->usuario = User::factory()->withDni('30111222')->create();
        $this->institucion = Institution::factory()->create(['name' => 'Instituto Belgrano']);
    }

    private function pedirBeca(string $tipo, ?User $usuario = null): InscriptionScholarship
    {
        $beca = Scholarship::firstWhere('code', $tipo) ?? Scholarship::factory()->$tipo()->create();

        return app(InscriptionService::class)->enroll($usuario ?? $this->usuario, $beca);
    }

    private function inscripcion(): Inscription
    {
        return $this->usuario->person->inscriptions()->firstOrFail();
    }

    /**
     * Un cuerpo válido para Estudio.
     *
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'career' => 'Profesorado de Historia',
            'career_year' => '2do año',
            'institution_id' => (string) $this->institucion->id,
            'institution_other' => '',
            'establishment_city' => 'Bahía Blanca',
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

        $this->assertNull($otro->person->inscriptions()->firstOrFail()->career);
    }

    /* ------------------------------ GET ------------------------------ */

    public function test_devuelve_los_datos_para_precargar(): void
    {
        $this->pedirBeca('study');
        $this->inscripcion()->update([
            'career' => 'Contador',
            'career_year' => '1ro',
            'institution_id' => $this->institucion->id,
            'establishment_city' => 'Tres Arroyos',
        ]);

        $this->actingAs($this->usuario)->getJson(self::URL)
            ->assertOk()
            ->assertExactJson(['data' => [
                'career' => 'Contador',
                'career_year' => '1ro',
                'institution_id' => $this->institucion->id,
                'establishment_city' => 'Tres Arroyos',
                'ticket_price' => null,
            ]]);
    }

    /* ------------------------------ PUT: Estudio ------------------------------ */

    public function test_estudio_guarda_carrera_anio_institucion_y_ciudad(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos())
            ->assertOk()
            ->assertJsonPath('data.institution_id', $this->institucion->id);

        $this->assertDatabaseHas('inscriptions', [
            'id' => $this->inscripcion()->id,
            'career' => 'Profesorado de Historia',
            'career_year' => '2do año',
            'institution_id' => $this->institucion->id,
            'establishment_city' => 'Bahía Blanca',
        ]);
    }

    public function test_estudio_exige_todos_los_campos(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['career', 'career_year', 'institution_id', 'establishment_city']);
    }

    public function test_si_pidio_las_dos_becas_rigen_las_reglas_de_estudio(): void
    {
        $this->pedirBeca('transport');
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->putJson(self::URL, $this->datos(['career_year' => '', 'establishment_city' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['career_year', 'establishment_city']);
    }

    /* ------------------------------ PUT: Transporte ------------------------------ */

    public function test_transporte_pide_carrera_institucion_y_valor_del_pasaje(): void
    {
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)
            ->putJson(self::URL, ['career' => 'Curso de Soldadura', 'institution_id' => (string) $this->institucion->id, 'ticket_price' => '1500'])
            ->assertOk()
            ->assertJsonPath('data.ticket_price', '1500.00');

        $this->assertDatabaseHas('inscriptions', [
            'id' => $this->inscripcion()->id,
            'career' => 'Curso de Soldadura',
            'institution_id' => $this->institucion->id,
            'ticket_price' => '1500.00',
            'career_year' => null,
            'establishment_city' => null,
        ]);
    }

    public function test_transporte_exige_el_valor_del_pasaje(): void
    {
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)
            ->putJson(self::URL, ['career' => 'Curso', 'institution_id' => (string) $this->institucion->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ticket_price']);

        $this->actingAs($this->usuario)
            ->putJson(self::URL, ['career' => 'Curso', 'institution_id' => (string) $this->institucion->id, 'ticket_price' => 'mucho'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ticket_price']);
    }

    public function test_el_valor_del_pasaje_acepta_coma(): void
    {
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)
            ->putJson(self::URL, ['career' => 'Curso', 'institution_id' => (string) $this->institucion->id, 'ticket_price' => '1500,50'])
            ->assertOk();

        $this->assertSame('1500.50', $this->inscripcion()->ticket_price);
    }

    public function test_transporte_ignora_el_anio_y_la_ciudad_si_llegan(): void
    {
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['ticket_price' => '1500']))->assertOk();

        $this->assertDatabaseHas('inscriptions', [
            'id' => $this->inscripcion()->id,
            'career_year' => null,
            'establishment_city' => null,
        ]);
    }

    public function test_con_las_dos_becas_cada_formulario_pide_solo_lo_suyo(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        // El formulario de Transporte pide el pasaje y no el año ni la ciudad (que son de Estudio).
        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->putJson(self::URL, $this->datos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ticket_price']);

        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->putJson(self::URL, $this->datos(['ticket_price' => '1500']))->assertOk();

        $this->assertSame('1500.00', (string) $this->inscripcion()->ticket_price);
        $this->assertNull($this->inscripcion()->career_year, 'el año es de Estudio: Transporte no lo guarda');

        // El de Estudio no pide el pasaje, no lo cambia, y guarda el año y la ciudad.
        $this->withSession(['beca_activa' => 'study'])->actingAs($this->usuario)->putJson(self::URL, $this->datos(['ticket_price' => '9999']))->assertOk();

        $this->assertSame('1500.00', (string) $this->inscripcion()->ticket_price);
        $this->assertSame('2do año', $this->inscripcion()->career_year);
    }

    public function test_estudio_solo_no_pide_ni_guarda_el_pasaje(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['ticket_price' => '1500']))->assertOk();

        $this->assertNull($this->inscripcion()->ticket_price);
    }

    /* ------------------------------ Institución ------------------------------ */

    public function test_rechaza_una_institucion_que_no_existe_o_esta_desactivada(): void
    {
        $this->pedirBeca('study');
        $inactiva = Institution::factory()->create(['is_active' => false]);

        foreach (['9999', (string) $inactiva->id] as $id) {
            $this->actingAs($this->usuario)->putJson(self::URL, $this->datos(['institution_id' => $id]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['institution_id']);
        }
    }

    public function test_otra_institucion_se_agrega_al_listado_al_final(): void
    {
        $this->pedirBeca('study');
        $ultimaOrden = (int) Institution::max('sort');

        $this->actingAs($this->usuario)
            ->putJson(self::URL, $this->datos(['institution_id' => 'otra', 'institution_other' => '  Escuela   de Arte  ']))
            ->assertOk();

        $nueva = Institution::firstWhere('name', 'Escuela de Arte');

        $this->assertNotNull($nueva);
        $this->assertSame($ultimaOrden + 1, $nueva->sort);
        $this->assertTrue($nueva->is_active);
        $this->assertSame($nueva->id, $this->inscripcion()->institution_id);
    }

    public function test_otra_institucion_igual_a_una_existente_no_se_duplica(): void
    {
        $this->pedirBeca('study');
        $cantidad = Institution::count();

        // Distinto en mayúsculas y tildes que "Instituto Belgrano".
        $this->actingAs($this->usuario)
            ->putJson(self::URL, $this->datos(['institution_id' => 'otra', 'institution_other' => 'INSTITUTO BÉLGRANO']))
            ->assertOk();

        $this->assertSame($cantidad, Institution::count());
        $this->assertSame($this->institucion->id, $this->inscripcion()->institution_id);
    }

    public function test_otra_exige_escribir_el_nombre(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->putJson(self::URL, $this->datos(['institution_id' => 'otra', 'institution_other' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['institution_other']);
    }

    public function test_el_nombre_escrito_se_ignora_si_elige_una_institucion_del_listado(): void
    {
        $this->pedirBeca('study');
        $cantidad = Institution::count();

        $this->actingAs($this->usuario)
            ->putJson(self::URL, $this->datos(['institution_other' => 'Algo que no se usa']))
            ->assertOk();

        $this->assertSame($cantidad, Institution::count());
    }
}
