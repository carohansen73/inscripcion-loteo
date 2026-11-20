<?php

namespace Tests\Feature;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Document;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Al darse de baja de la última beca se borra todo lo que no hace falta para la auditoría (ver LimpiezaDeBajaService).
 */
class LimpiezaDeBajaTest extends TestCase
{
    use RefreshDatabase;

    private Scholarship $estudio;

    private User $alumno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        $this->estudio = Scholarship::factory()->study()->create();
        Call::factory()->create();
        $this->alumno = User::factory()->create();
    }

    private function inscribirse(User $usuario): Inscription
    {
        $this->actingAs($usuario)->post(route('inscripciones.store', $this->estudio->code));

        return Inscription::where('applicant_person_id', $usuario->person->id)->firstOrFail();
    }

    private function darseDeBaja(User $usuario): void
    {
        $this->actingAs($usuario)->delete(route('inscripciones.destroy', $this->estudio->code));
    }

    private function documentoDe(Person $persona, ?Inscription $inscripcion = null): Document
    {
        $ruta = 'docs/'.uniqid().'.pdf';
        Storage::disk('local')->put($ruta, 'x');

        return Document::factory()->create([
            'person_id' => $persona->id,
            'inscription_id' => $inscripcion?->id,
            'disk' => 'local',
            'path' => $ruta,
        ]);
    }

    public function test_se_borran_los_datos_de_la_inscripcion_y_queda_lo_de_la_auditoria(): void
    {
        $inscripcion = $this->inscribirse($this->alumno);
        $inscripcion->forceFill([
            'career' => 'Enfermería', 'career_year' => '2do año', 'housing' => 'alquila', 'ticket_price' => 1500,
            'occupation' => 'Mozo', 'declared_income' => 100000, 'applicant_note' => 'hola', 'snapshot' => ['a' => 1],
            'submitted_at' => now(),
        ])->save();
        $inscripcion->scholarships()->update(['decision_reason' => 'motivo']);

        $this->darseDeBaja($this->alumno);

        $inscripcion = Inscription::withTrashed()->findOrFail($inscripcion->id);
        foreach (['career', 'career_year', 'housing', 'ticket_price', 'occupation', 'declared_income', 'applicant_note', 'snapshot'] as $columna) {
            $this->assertNull($inscripcion->{$columna}, $columna);
        }
        $this->assertNull($inscripcion->scholarships()->first()->decision_reason);

        // Auditoría: queda la inscripción, su beca retirada, el historial, la fecha de envío y la persona.
        $this->assertNotNull($inscripcion->reference ?? $inscripcion->id);
        $this->assertNotNull($inscripcion->submitted_at);
        $this->assertSame(ScholarshipStatus::Retirada, $inscripcion->scholarships()->first()->status);
        $this->assertTrue($inscripcion->events()->exists());
        $this->assertNotNull(Person::find($this->alumno->person->id));
    }

    public function test_se_borran_el_dni_del_alumno_y_los_familiares_sin_uso(): void
    {
        $inscripcion = $this->inscribirse($this->alumno);
        $dniAlumno = $this->documentoDe($this->alumno->person);
        $madre = Person::factory()->create();
        HouseholdMember::factory()->create([
            'inscription_id' => $inscripcion->id, 'person_id' => $madre->id, 'relationship' => HouseholdRelationship::Madre,
        ]);
        $dniMadre = $this->documentoDe($madre);

        $this->darseDeBaja($this->alumno);

        $this->assertNull(Document::withTrashed()->find($dniAlumno->id));
        $this->assertNull(Document::withTrashed()->find($dniMadre->id));
        Storage::disk('local')->assertMissing($dniAlumno->path);
        Storage::disk('local')->assertMissing($dniMadre->path);
        $this->assertNull(Person::withTrashed()->find($madre->id), 'la madre sin uso se borra');
        $this->assertNotNull(Person::find($this->alumno->person->id), 'el alumno nunca se borra');
    }

    public function test_la_madre_compartida_con_un_hermano_no_se_borra(): void
    {
        $inscripcion = $this->inscribirse($this->alumno);
        $hermano = User::factory()->create();
        $inscripcionDelHermano = $this->inscribirse($hermano);

        $madre = Person::factory()->create();
        foreach ([$inscripcion, $inscripcionDelHermano] as $cada) {
            HouseholdMember::factory()->create([
                'inscription_id' => $cada->id, 'person_id' => $madre->id, 'relationship' => HouseholdRelationship::Madre,
            ]);
        }
        $dniMadre = $this->documentoDe($madre);

        $this->darseDeBaja($this->alumno);

        $this->assertNotNull(Person::find($madre->id));
        $this->assertNotNull(Document::find($dniMadre->id));
        Storage::disk('local')->assertExists($dniMadre->path);
        $this->assertSame(1, HouseholdMember::where('inscription_id', $inscripcionDelHermano->id)->count());
    }

    public function test_el_dni_del_alumno_se_conserva_si_tiene_otra_inscripcion_viva(): void
    {
        $this->inscribirse($this->alumno);
        $otroAnio = Inscription::factory()->create(['applicant_person_id' => $this->alumno->person->id, 'call_id' => Call::factory()->create()->id]);
        $dni = $this->documentoDe($this->alumno->person);

        $this->darseDeBaja($this->alumno);

        $this->assertNotNull(Document::find($dni->id));
        Storage::disk('local')->assertExists($dni->path);
        $this->assertNotNull($otroAnio->fresh());
    }

    public function test_al_volver_a_inscribirse_empieza_de_cero(): void
    {
        $inscripcion = $this->inscribirse($this->alumno);
        $inscripcion->forceFill(['career' => 'Enfermería'])->save();
        $this->documentoDe($this->alumno->person);

        $this->darseDeBaja($this->alumno);
        $this->inscribirse($this->alumno);

        $this->assertNull($inscripcion->fresh()->career);
        $this->assertSame(0, Document::count());
    }

    public function test_el_comando_limpia_las_inscripciones_que_ya_estaban_de_baja(): void
    {
        $inscripcion = $this->inscribirse($this->alumno);
        $inscripcion->scholarships()->update(['status' => ScholarshipStatus::Retirada]);
        $inscripcion->forceFill(['career' => 'Enfermería'])->save();
        $inscripcion->delete();
        $dni = $this->documentoDe($this->alumno->person);

        $this->artisan('becas:limpiar-bajas')->assertSuccessful();

        $this->assertNull(Inscription::withTrashed()->find($inscripcion->id)->career);
        $this->assertNull(Document::find($dni->id));
    }
}
