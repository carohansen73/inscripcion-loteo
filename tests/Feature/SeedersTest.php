<?php

namespace Tests\Feature;

use App\Enums\DocumentStage;
use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use App\Models\Call;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Models\Institution;
use App\Models\Scholarship;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Los datos base que necesita el sitio para funcionar. Los seeders son idempotentes.
 */
class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_seeders_cargan_roles_y_becas(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(['member', 'admin', 'superadmin'], Role::pluck('name')->all());
        $this->assertSame(['study', 'transport'], Scholarship::orderBy('sort')->pluck('code')->all());
    }

    public function test_correr_los_seeders_dos_veces_no_duplica_nada(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = $this->counts();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, $this->counts());
        $this->assertSame(3, Role::count());
        $this->assertSame(2, Scholarship::count());
        $this->assertSame(13, Institution::count());
    }

    public function test_el_dni_de_los_hijos_es_obligatorio_frente_y_dorso(): void
    {
        $this->seed(DatabaseSeeder::class);

        $requisitos = DocumentRequirement::where('subject', DocumentSubject::Hijo)->with('documentType')->get();

        $this->assertEqualsCanonicalizing(['dni_front', 'dni_back'], $requisitos->pluck('documentType.code')->all());
        $this->assertTrue($requisitos->every(fn ($requisito) => $requisito->is_required));
    }

    public function test_la_migracion_de_datos_vuelve_obligatorio_el_dni_de_los_hijos_ya_cargado(): void
    {
        $this->seed(DatabaseSeeder::class);
        // Como estaba en las bases anteriores: opcional.
        DocumentRequirement::where('subject', DocumentSubject::Hijo)->update(['is_required' => false]);
        DocumentRequirement::where('subject', DocumentSubject::Madre)->update(['is_required' => false]);

        (require database_path('migrations/2026_11_03_100000_hacer_obligatorio_el_dni_de_los_hijos.php'))->up();

        $this->assertFalse(DocumentRequirement::where('subject', DocumentSubject::Hijo)->where('is_required', false)->exists());
        $this->assertTrue(DocumentRequirement::where('subject', DocumentSubject::Madre)->where('is_required', false)->exists(), 'No toca a los demás');
    }

    public function test_hay_una_convocatoria_2026(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('Becas Municipales 2026', Call::where('year', 2026)->value('name'));

        $call = Call::where('year', 2026)->first();
        $this->assertSame('2026-12-01', $call->opens_at->toDateString());
        $this->assertSame('2027-03-15', $call->closes_at->toDateString());
        $this->assertSame('2027-07-01', $call->follow_up_opens_at->toDateString());
        $this->assertSame('2027-07-30', $call->follow_up_closes_at->toDateString());
    }

    public function test_el_listado_de_instituciones_conserva_el_orden_y_no_tiene_otra(): void
    {
        $this->seed(DatabaseSeeder::class);

        $names = Institution::orderBy('sort')->pluck('name');

        $this->assertSame('I.S.F.D. y T. N°33', $names->first());
        $this->assertSame('Universidad Nacional del Centro (U.N.I.C.E.N.)', $names->last());
        $this->assertFalse($names->contains('Otra'));
    }

    public function test_los_seeders_no_pisan_lo_que_se_edito_desde_el_panel(): void
    {
        $this->seed(DatabaseSeeder::class);

        $opensAt = now()->addYear()->startOfDay();
        Call::where('year', 2026)->update(['opens_at' => $opensAt]);
        Institution::where('name', 'CRESta')->update(['is_active' => false]);
        DocumentRequirement::query()->update(['is_required' => false]);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Call::where('year', 2026)->first()->opens_at->equalTo($opensAt));
        $this->assertFalse(Institution::where('name', 'CRESta')->first()->is_active);
        $this->assertSame(0, DocumentRequirement::where('is_required', true)->count());
    }

    public function test_estudio_pide_mas_documentos_que_transporte(): void
    {
        $this->seed(DatabaseSeeder::class);

        $study = $this->requirementsOf('study');
        $transport = $this->requirementsOf('transport');

        // Estudio: ingresos, plan de estudios y acta de los padres; Transporte no.
        $this->assertContains('income_proof', $study->pluck('documentType.code')->all());
        $this->assertContains('study_plan', $study->pluck('documentType.code')->all());
        $this->assertNotContains('income_proof', $transport->pluck('documentType.code')->all());
        $this->assertNotContains('study_plan', $transport->pluck('documentType.code')->all());
        $this->assertNotContains('absent_parent_proof', $transport->pluck('documentType.code')->all());
    }

    public function test_el_seguimiento_de_mitad_de_ano_existe_solo_en_estudio(): void
    {
        $this->seed(DatabaseSeeder::class);

        $followUp = fn (string $code) => $this->requirementsOf($code)
            ->filter(fn ($r) => $r->stage === DocumentStage::Seguimiento)
            ->pluck('documentType.code')
            ->all();

        $this->assertEqualsCanonicalizing(
            ['academic_record', 'approved_subjects', 'current_subjects', 'enrollment_certificate'],
            $followUp('study'),
        );
        $this->assertSame([], $followUp('transport'));
    }

    public function test_transporte_y_estudio_piden_el_dni_de_la_madre_y_el_padre_pero_solo_estudio_el_de_los_hijos(): void
    {
        $this->seed(DatabaseSeeder::class);

        $subjectsWithDni = fn (string $code) => $this->requirementsOf($code)
            ->filter(fn ($r) => $r->documentType->code === 'dni_front')
            ->pluck('subject')
            ->all();

        foreach (['transport', 'study'] as $beca) {
            $this->assertContains(DocumentSubject::Madre, $subjectsWithDni($beca));
            $this->assertContains(DocumentSubject::Padre, $subjectsWithDni($beca));
        }

        $this->assertContains(DocumentSubject::Hijo, $subjectsWithDni('study'));
        $this->assertNotContains(DocumentSubject::Hijo, $subjectsWithDni('transport'));
    }

    public function test_cada_documento_de_la_inscripcion_tiene_su_paso_y_el_seguimiento_no(): void
    {
        $this->seed(DatabaseSeeder::class);

        $requisitos = DocumentRequirement::all();

        foreach ($requisitos as $requisito) {
            if ($requisito->stage === DocumentStage::Inscripcion) {
                $this->assertNotNull($requisito->step, "El requisito {$requisito->id} de la inscripción no tiene paso.");
            } else {
                $this->assertNull($requisito->step, 'El seguimiento no es un paso del formulario.');
            }
        }
    }

    public function test_los_documentos_se_piden_en_el_paso_que_corresponde(): void
    {
        $this->seed(DatabaseSeeder::class);

        $paso = fn (string $beca, string $documento, DocumentSubject $sujeto) => $this->requirementsOf($beca)
            ->first(fn ($r) => $r->documentType->code === $documento && $r->subject === $sujeto && $r->stage === DocumentStage::Inscripcion)
            ->step;

        $this->assertSame(FormStep::Identidad, $paso('study', 'dni_front', DocumentSubject::Alumno));
        $this->assertSame(FormStep::Identidad, $paso('study', 'dni_back', DocumentSubject::Hijo));
        $this->assertSame(FormStep::Estudios, $paso('study', 'enrollment_certificate', DocumentSubject::Alumno));
        $this->assertSame(FormStep::Estudios, $paso('study', 'study_plan', DocumentSubject::Alumno));
        $this->assertSame(FormStep::Extra, $paso('study', 'income_proof', DocumentSubject::Alumno));
        $this->assertSame(FormStep::Extra, $paso('study', 'other', DocumentSubject::Alumno));
        $this->assertSame(FormStep::Madre, $paso('study', 'income_proof', DocumentSubject::Madre));
        $this->assertSame(FormStep::Madre, $paso('study', 'absent_parent_proof', DocumentSubject::Madre));
        $this->assertSame(FormStep::Padre, $paso('study', 'dni_back', DocumentSubject::Padre));

        // Transporte no tiene paso "extra": "otros" va con los estudios. Sea madre o padre, va en "progenitor".
        $this->assertSame(FormStep::Estudios, $paso('transport', 'other', DocumentSubject::Alumno));
        foreach ([DocumentSubject::Madre, DocumentSubject::Padre] as $sujeto) {
            $this->assertSame(FormStep::Progenitor, $paso('transport', 'dni_front', $sujeto));
        }
    }

    public function test_el_dni_es_permanente_y_la_constancia_es_anual(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('persona', DocumentType::where('code', 'dni_front')->first()->owner->value);
        $this->assertSame('inscripcion', DocumentType::where('code', 'enrollment_certificate')->first()->owner->value);
    }

    public function test_la_inscripcion_ya_no_guarda_la_institucion_como_texto(): void
    {
        $this->assertFalse(Schema::hasColumn('inscriptions', 'institution_other'));
        $this->assertTrue(Schema::hasColumn('inscriptions', 'institution_id'));
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'calls' => Call::count(),
            'institutions' => Institution::count(),
            'document_types' => DocumentType::count(),
            'document_requirements' => DocumentRequirement::count(),
        ];
    }

    private function requirementsOf(string $scholarshipCode)
    {
        return DocumentRequirement::with('documentType')
            ->whereHas('scholarship', fn ($q) => $q->where('code', $scholarshipCode))
            ->get();
    }
}
