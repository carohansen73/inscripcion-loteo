<?php

namespace Tests\Feature;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipType;
use App\Models\Person;
use App\Models\Scholarship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las reglas de cada beca .
 */
class ScholarshipTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_beca_del_catalogo_tiene_su_tipo(): void
    {
        $this->assertSame(ScholarshipType::Estudio, Scholarship::factory()->study()->create()->type());
        $this->assertSame(ScholarshipType::Transporte, Scholarship::factory()->transport()->create()->type());
    }

    public function test_el_valor_del_enum_es_el_codigo_de_la_beca(): void
    {
        $this->assertSame('study', ScholarshipType::Estudio->value);
        $this->assertSame('transport', ScholarshipType::Transporte->value);
    }

    public function test_estudio_pide_madre_y_padre_siempre(): void
    {
        $this->assertSame(2, ScholarshipType::Estudio->parentsToLoad(true));
        $this->assertSame(2, ScholarshipType::Estudio->parentsToLoad(false));
        $this->assertSame(
            [HouseholdRelationship::Madre, HouseholdRelationship::Padre],
            ScholarshipType::Estudio->parentRelationships(),
        );
    }

    public function test_transporte_pide_un_progenitor_o_responsable_solo_a_menores(): void
    {
        $this->assertSame(1, ScholarshipType::Transporte->parentsToLoad(true));
        $this->assertSame(0, ScholarshipType::Transporte->parentsToLoad(false));
        $this->assertContains(HouseholdRelationship::Responsable, ScholarshipType::Transporte->parentRelationships());
    }

    public function test_solo_estudio_pide_ingresos_ausencia_de_progenitor_y_seguimiento(): void
    {
        $this->assertTrue(ScholarshipType::Estudio->asksParentIncome());
        $this->assertTrue(ScholarshipType::Estudio->allowsMissingParent());
        $this->assertTrue(ScholarshipType::Estudio->hasFollowUp());

        $this->assertFalse(ScholarshipType::Transporte->asksParentIncome());
        $this->assertFalse(ScholarshipType::Transporte->allowsMissingParent());
        $this->assertFalse(ScholarshipType::Transporte->hasFollowUp());
    }

    public function test_si_pide_las_dos_rige_estudio(): void
    {
        $this->assertSame(ScholarshipType::Estudio, ScholarshipType::governing([ScholarshipType::Transporte, ScholarshipType::Estudio]));
        $this->assertSame(ScholarshipType::Transporte, ScholarshipType::governing([ScholarshipType::Transporte]));
        $this->assertNull(ScholarshipType::governing([]));
    }

    public function test_la_mayoria_de_edad_sale_de_la_configuracion(): void
    {
        $this->assertSame(18, config('becas.majority_age'));

        $this->assertTrue(Person::factory()->make(['birth_date' => now()->subYears(17)->subDay()])->isMinor());
        $this->assertFalse(Person::factory()->make(['birth_date' => now()->subYears(18)])->isMinor());
        $this->assertTrue(Person::factory()->make(['birth_date' => null])->isMinor());
    }
}
