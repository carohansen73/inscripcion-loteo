<?php

namespace Tests\Feature\Admin;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Filtros del listado de inscripciones: botones de estado con cantidades, "revisada por", renovación y hermanos.
 */
class FiltrosDeListadoTest extends TestCase
{
    use RefreshDatabase;

    private Call $convocatoria;

    private int $numero = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ScholarshipSeeder::class);
        $this->convocatoria = Call::factory()->create();
    }

    /**
     * Una inscripción enviada con su beca de Estudio en ese estado.
     */
    private function inscripcion(
        string $apellido,
        ScholarshipStatus $estado = ScholarshipStatus::EnRevision,
        ?Call $convocatoria = null,
        ?Person $alumno = null,
        ?User $revisor = null,
    ): Inscription {
        $inscripcion = Inscription::factory()->create([
            'call_id' => ($convocatoria ?? $this->convocatoria)->id,
            'applicant_person_id' => ($alumno ?? Person::factory()->complete()->create(['last_name' => $apellido]))->id,
            'reference' => 'BEC-2026-'.str_pad((string) ++$this->numero, 6, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
        ]);

        InscriptionScholarship::factory()->withStatus($estado)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'study')->id,
            'decided_by' => $revisor?->id,
        ]);

        return $inscripcion;
    }

    private function compartir(Inscription $uno, Inscription $otro, HouseholdRelationship $vinculo = HouseholdRelationship::Madre): void
    {
        $persona = Person::factory()->complete()->create();

        foreach ([$uno, $otro] as $inscripcion) {
            HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'person_id' => $persona->id, 'relationship' => $vinculo]);
        }
    }

    private function listado(array $filtros = [])
    {
        return $this->actingAs(User::factory()->admin()->create())->get(route('admin.inscripciones.estudio', $filtros));
    }

    /* ---------------------------- Botones de estado ---------------------------- */

    public function test_los_botones_de_estado_muestran_cuantas_hay_de_cada_una(): void
    {
        $this->inscripcion('Uno');
        $this->inscripcion('Dos');
        $this->inscripcion('Tres', ScholarshipStatus::Aprobada);
        $this->inscripcion('Cuatro', ScholarshipStatus::Borrador);   // no cuenta
        $this->inscripcion('Cinco', ScholarshipStatus::Retirada);    // no cuenta

        $this->listado()->assertOk()
            ->assertSee('Todas (3)')
            ->assertSee('En revisión (2)')
            ->assertSee('Incompleta (0)')
            ->assertSee('Aprobada (1)')
            ->assertSee('Rechazada (0)');
    }

    public function test_los_botones_cuentan_el_total_aunque_haya_otros_filtros(): void
    {
        $this->inscripcion('Gómez');
        $this->inscripcion('Pérez', ScholarshipStatus::Aprobada);

        $this->listado(['buscar' => 'Gómez'])->assertOk()
            ->assertSee('Todas (2)')
            ->assertSee('Aprobada (1)');
    }

    public function test_el_boton_del_estado_elegido_queda_marcado_y_conserva_los_otros_filtros(): void
    {
        $this->inscripcion('Gómez', ScholarshipStatus::Aprobada);

        $html = $this->listado(['estado' => 'aprobada', 'buscar' => 'Gómez'])->assertOk()->getContent();

        $this->assertStringContainsString('aria-current="page"', $html);
        // El botón "Todas" conserva la búsqueda pero no el estado.
        $this->assertStringContainsString(route('admin.inscripciones.estudio', ['buscar' => 'Gómez']), html_entity_decode($html));
    }

    public function test_sin_convocatoria_los_botones_dan_cero(): void
    {
        Call::query()->delete();

        $this->listado()->assertOk()->assertSee('Todas (0)');
    }

    /* ------------------------------ Revisada por ------------------------------ */

    public function test_filtra_por_quien_reviso(): void
    {
        $ana = User::factory()->admin()->create(['email' => 'ana@example.test']);
        $luis = User::factory()->admin()->create(['email' => 'luis@example.test']);
        $this->inscripcion('DeAna', ScholarshipStatus::Aprobada, revisor: $ana);
        $this->inscripcion('DeLuis', ScholarshipStatus::Rechazada, revisor: $luis);
        $this->inscripcion('SinRevisar');

        $this->listado(['revisada_por' => $ana->id])->assertOk()
            ->assertSee('DeAna')->assertDontSee('DeLuis')->assertDontSee('SinRevisar');
    }

    public function test_filtra_las_que_nadie_reviso(): void
    {
        $ana = User::factory()->admin()->create();
        $this->inscripcion('DeAna', ScholarshipStatus::Aprobada, revisor: $ana);
        $this->inscripcion('SinRevisar');

        $this->listado(['revisada_por' => 'ninguno'])->assertOk()
            ->assertSee('SinRevisar')->assertDontSee('DeAna');
    }

    public function test_el_desplegable_lista_solo_a_quienes_ya_decidieron(): void
    {
        $ana = User::factory()->admin()->create(['email' => 'ana@example.test']);
        User::factory()->admin()->create(['email' => 'nuncadecidio@example.test']);
        $this->inscripcion('DeAna', ScholarshipStatus::Aprobada, revisor: $ana);

        $this->listado()->assertOk()
            ->assertSee('ana@example.test')
            ->assertDontSee('nuncadecidio@example.test')
            ->assertSee('Sin revisar');
    }

    /* -------------------------------- Renovación ------------------------------- */

    public function test_filtra_renovaciones_y_primera_vez(): void
    {
        $anterior = Call::factory()->create(['year' => 2021]);

        $renueva = Person::factory()->complete()->create(['last_name' => 'Renueva']);
        $this->inscripcion('x', ScholarshipStatus::Aprobada, $anterior, $renueva);
        $this->inscripcion('x', alumno: $renueva);

        $rechazada = Person::factory()->complete()->create(['last_name' => 'AntesRechazada']);
        $this->inscripcion('x', ScholarshipStatus::Rechazada, $anterior, $rechazada);
        $this->inscripcion('x', alumno: $rechazada);

        $this->inscripcion('PrimeraVez');

        $this->listado(['renovacion' => 'si'])->assertOk()
            ->assertSee('Renueva')->assertDontSee('AntesRechazada')->assertDontSee('PrimeraVez');

        $this->listado(['renovacion' => 'no'])->assertOk()
            ->assertSee('AntesRechazada')->assertSee('PrimeraVez')->assertDontSee('Renueva');
    }

    /* ---------------------------------- Hermanos --------------------------------- */

    public function test_filtra_con_y_sin_hermanos(): void
    {
        $a = $this->inscripcion('HermanoA');
        $b = $this->inscripcion('HermanoB');
        $this->compartir($a, $b);
        $this->inscripcion('Hijo Unico');

        $this->listado(['hermanos' => 'si'])->assertOk()
            ->assertSee('HermanoA')->assertSee('HermanoB')->assertDontSee('Hijo Unico');

        $this->listado(['hermanos' => 'no'])->assertOk()
            ->assertSee('Hijo Unico')->assertDontSee('HermanoA')->assertDontSee('HermanoB');
    }

    public function test_el_padre_compartido_tambien_cuenta_como_hermanos(): void
    {
        $a = $this->inscripcion('HermanoA');
        $b = $this->inscripcion('HermanoB');
        $this->compartir($a, $b, HouseholdRelationship::Padre);

        $this->listado(['hermanos' => 'si'])->assertOk()->assertSee('HermanoA')->assertSee('HermanoB');
    }

    public function test_un_hermano_en_borrador_o_de_otra_convocatoria_no_cuenta(): void
    {
        $a = $this->inscripcion('Aislada');
        $this->compartir($a, $this->inscripcion('Borrador', ScholarshipStatus::Borrador));
        $this->compartir($a, $this->inscripcion('OtroAnio', convocatoria: Call::factory()->create(['year' => 2022])));

        $this->listado(['hermanos' => 'si'])->assertOk()->assertDontSee('Aislada');
        $this->listado(['hermanos' => 'no'])->assertOk()->assertSee('Aislada');
    }

    public function test_compartir_un_hijo_no_cuenta_como_hermanos(): void
    {
        $a = $this->inscripcion('Padre1');
        $b = $this->inscripcion('Padre2');
        $this->compartir($a, $b, HouseholdRelationship::Hijo);

        $this->listado(['hermanos' => 'si'])->assertOk()->assertDontSee('Padre1')->assertDontSee('Padre2');
    }

    /* -------------------------------- Combinados -------------------------------- */

    public function test_los_filtros_se_combinan(): void
    {
        $ana = User::factory()->admin()->create();
        $a = $this->inscripcion('Combina', ScholarshipStatus::Aprobada, revisor: $ana);
        $b = $this->inscripcion('Hermana', ScholarshipStatus::Aprobada);
        $this->compartir($a, $b);

        $this->listado(['estado' => 'aprobada', 'hermanos' => 'si', 'revisada_por' => $ana->id])->assertOk()
            ->assertSee('Combina')->assertDontSee('Hermana');
    }

    public function test_los_valores_invalidos_se_rechazan(): void
    {
        $admin = User::factory()->admin()->create();
        $url = route('admin.inscripciones.estudio');

        foreach (['revisada_por' => 'cualquiera', 'renovacion' => 'tal vez', 'hermanos' => '1'] as $campo => $valor) {
            $this->actingAs($admin)->from($url)->get(route('admin.inscripciones.estudio', [$campo => $valor]))
                ->assertSessionHasErrors($campo);
        }
    }

    public function test_el_formulario_conserva_lo_elegido(): void
    {
        $this->listado(['renovacion' => 'si', 'hermanos' => 'no'])->assertOk()
            ->assertSeeInOrder(['value="si" selected', 'value="no" selected'], false);
    }
}
