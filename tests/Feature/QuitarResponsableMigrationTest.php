<?php

namespace Tests\Feature;

use App\Enums\HouseholdRelationship;
use App\Models\Document;
use App\Models\DocumentRequirement;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * La migración de datos que saca el vínculo "responsable": las filas viejas se convierten para que el sistema
 * (que ya no conoce ese valor) pueda seguir leyéndolas.
 */
class QuitarResponsableMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migrar(): void
    {
        (require base_path('database/migrations/2026_11_13_100000_remove_responsable_from_family.php'))->up();
    }

    /**
     * Un integrante con el valor viejo "responsable" (el enum ya no lo permite, por eso se escribe a mano).
     */
    private function responsableViejo(Inscription $inscripcion): HouseholdMember
    {
        $miembro = HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'relationship' => HouseholdRelationship::Padre]);
        DB::table('household_members')->where('id', $miembro->id)->update(['relationship' => 'responsable']);

        return $miembro;
    }

    public function test_el_responsable_pasa_a_madre_si_estaba_libre(): void
    {
        $inscripcion = Inscription::factory()->create();
        $miembro = $this->responsableViejo($inscripcion);

        $this->migrar();

        $this->assertSame('madre', DB::table('household_members')->where('id', $miembro->id)->value('relationship'));
    }

    public function test_si_la_madre_estaba_ocupada_pasa_a_padre(): void
    {
        $inscripcion = Inscription::factory()->create();
        HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'relationship' => HouseholdRelationship::Madre]);
        $miembro = $this->responsableViejo($inscripcion);

        $this->migrar();

        $this->assertSame('padre', DB::table('household_members')->where('id', $miembro->id)->value('relationship'));
    }

    public function test_si_madre_y_padre_estaban_ocupados_esa_fila_se_borra_y_no_se_toca_lo_demas(): void
    {
        $inscripcion = Inscription::factory()->create();
        $madre = HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'relationship' => HouseholdRelationship::Madre]);
        $padre = HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'relationship' => HouseholdRelationship::Padre]);
        $miembro = $this->responsableViejo($inscripcion);

        $this->migrar();

        $this->assertDatabaseMissing('household_members', ['id' => $miembro->id]);
        $this->assertDatabaseHas('household_members', ['id' => $madre->id, 'relationship' => 'madre']);
        $this->assertDatabaseHas('household_members', ['id' => $padre->id, 'relationship' => 'padre']);
    }

    public function test_los_requisitos_de_documentos_se_convierten(): void
    {
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);

        // Como estaban antes: el paso de Transporte se llamaba "responsable" y había requisitos del sujeto "responsable".
        $madre = DocumentRequirement::where('step', 'progenitor')->where('subject', 'madre')->firstOrFail();
        DB::table('document_requirements')->where('id', $madre->id)->update(['step' => 'responsable']);

        $deResponsable = DocumentRequirement::where('step', 'progenitor')->where('subject', 'padre')->firstOrFail();
        DB::table('document_requirements')->where('id', $deResponsable->id)->update(['step' => 'responsable', 'subject' => 'responsable']);

        $this->migrar();

        $this->assertSame('progenitor', DB::table('document_requirements')->where('id', $madre->id)->value('step'));
        $this->assertDatabaseMissing('document_requirements', ['id' => $deResponsable->id]);
        $this->assertSame(0, DB::table('document_requirements')->where('subject', 'responsable')->orWhere('step', 'responsable')->count());
    }

    public function test_los_documentos_subidos_como_responsable_pasan_a_madre(): void
    {
        $documento = Document::factory()->create();
        DB::table('documents')->where('id', $documento->id)->update(['subject' => 'responsable']);

        $this->migrar();

        $this->assertSame('madre', DB::table('documents')->where('id', $documento->id)->value('subject'));
    }

    public function test_correrla_de_nuevo_no_cambia_nada(): void
    {
        $inscripcion = Inscription::factory()->create();
        $miembro = $this->responsableViejo($inscripcion);

        $this->migrar();
        $this->migrar();

        $this->assertSame('madre', DB::table('household_members')->where('id', $miembro->id)->value('relationship'));
        $this->assertSame(1, HouseholdMember::count());
    }
}
