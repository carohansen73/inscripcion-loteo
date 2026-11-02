<?php

namespace Tests\Feature;

use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Document;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pedir una beca y darse de baja desde "Mi panel": una inscripción por persona y convocatoria,
 * con sus becas, y un historial de quién hizo qué.
 */
class InscriptionTest extends TestCase
{
    use RefreshDatabase;

    private Scholarship $study;

    private Scholarship $transport;

    private Call $call;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->study = Scholarship::factory()->study()->create();
        $this->transport = Scholarship::factory()->transport()->create();
        $this->call = Call::factory()->create();
        $this->user = User::factory()->create();
    }

    private function enroll(Scholarship $scholarship, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)->post(route('inscripciones.store', $scholarship->code));
    }

    private function withdraw(Scholarship $scholarship, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)->delete(route('inscripciones.destroy', $scholarship->code));
    }

    /* ------------------------------- Pedir una beca ------------------------------- */

    public function test_pedir_una_beca_crea_la_inscripcion_en_borrador_y_deja_historial(): void
    {
        $this->enroll($this->study)->assertRedirect(route('panel'))->assertSessionHas('status');

        $inscription = Inscription::firstOrFail();
        $this->assertSame($this->user->person->id, $inscription->applicant_person_id);
        $this->assertSame($this->call->id, $inscription->call_id);
        $this->assertSame(ScholarshipStatus::Borrador, $inscription->scholarships->sole()->status);

        $this->assertEquals(
            [InscriptionEventType::InscripcionCreada, InscriptionEventType::BecaAgregada],
            $inscription->events()->orderBy('id')->get()->pluck('type')->all(),
        );
        $this->assertSame($this->user->id, $inscription->events()->first()->actor_id);
    }

    public function test_pedir_la_segunda_beca_usa_la_misma_inscripcion(): void
    {
        $this->enroll($this->study);
        $this->enroll($this->transport);

        $this->assertSame(1, Inscription::count());
        $this->assertSame(2, InscriptionScholarship::count());
    }

    public function test_pedir_dos_veces_la_misma_beca_no_duplica_nada(): void
    {
        $this->enroll($this->study);
        $this->enroll($this->study);

        $this->assertSame(1, Inscription::count());
        $this->assertSame(1, InscriptionScholarship::count());
        $this->assertSame(2, $this->user->person->inscriptions()->first()->events()->count());
    }

    public function test_cada_alumno_tiene_su_propia_inscripcion(): void
    {
        $this->enroll($this->study);
        $this->enroll($this->study, User::factory()->create());

        $this->assertSame(2, Inscription::count());
    }

    public function test_no_se_puede_pedir_antes_de_que_abra_la_convocatoria(): void
    {
        $this->call->update(['opens_at' => now()->addWeek(), 'closes_at' => now()->addMonth()]);

        $this->enroll($this->study)->assertRedirect(route('panel'))->assertSessionHas('error');

        $this->assertSame(0, Inscription::count());
    }

    public function test_no_se_puede_pedir_con_la_convocatoria_cerrada(): void
    {
        $this->call->update(['opens_at' => now()->subMonths(2), 'closes_at' => now()->subDay()]);

        $this->enroll($this->study)->assertSessionHas('error');

        $this->assertSame(0, Inscription::count());
    }

    public function test_no_se_puede_pedir_sin_convocatoria(): void
    {
        $this->call->delete();

        $this->enroll($this->study)->assertSessionHas('error');

        $this->assertSame(0, Inscription::count());
    }

    public function test_no_se_puede_pedir_una_beca_inactiva(): void
    {
        $this->transport->update(['is_active' => false]);

        $this->enroll($this->transport)->assertSessionHas('error');

        $this->assertSame(0, Inscription::count());
    }

    public function test_hace_falta_sesion_y_email_verificado(): void
    {
        $this->post(route('inscripciones.store', $this->study->code))->assertRedirect(route('login'));

        $this->enroll($this->study, User::factory()->unverified()->create())
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Inscription::count());
    }

    public function test_una_beca_inexistente_da_404(): void
    {
        $this->actingAs($this->user)->post('/inscripciones/no-existe')->assertNotFound();
    }

    /* ------------------------------ Darse de baja ------------------------------ */

    public function test_darse_de_baja_de_una_beca_deja_la_otra_intacta(): void
    {
        $this->enroll($this->study);
        $this->enroll($this->transport);

        $this->withdraw($this->transport)->assertRedirect(route('panel'))->assertSessionHas('status');

        $inscription = Inscription::firstOrFail();
        $status = fn (Scholarship $scholarship) => $inscription->scholarships()
            ->where('scholarship_id', $scholarship->id)->first()->status;

        $this->assertSame(ScholarshipStatus::Retirada, $status($this->transport));
        $this->assertSame(ScholarshipStatus::Borrador, $status($this->study));
        $this->assertFalse($inscription->trashed());
        $this->assertTrue($inscription->events()->where('type', InscriptionEventType::BecaRetirada)->exists());
    }

    public function test_al_retirar_la_ultima_beca_se_elimina_la_inscripcion_y_queda_el_historial(): void
    {
        Storage::fake('local');
        $this->enroll($this->study);
        $inscription = Inscription::firstOrFail();

        Storage::disk('local')->put('docs/constancia.pdf', 'x');
        $document = Document::factory()->create([
            'inscription_id' => $inscription->id,
            'disk' => 'local',
            'path' => 'docs/constancia.pdf',
        ]);
        HouseholdMember::factory()->create(['inscription_id' => $inscription->id]);

        $this->withdraw($this->study);

        $this->assertSoftDeleted($inscription);
        $this->assertSame(0, HouseholdMember::count());
        $this->assertNull(Document::withTrashed()->find($document->id));
        Storage::disk('local')->assertMissing('docs/constancia.pdf');

        // El historial y la persona quedan: sirve de constancia de quién la dio de baja.
        $deleted = $inscription->events()->where('type', InscriptionEventType::InscripcionEliminada)->first();
        $this->assertSame($this->user->id, $deleted->actor_id);
        $this->assertNotNull(Person::find($this->user->person->id));
    }

    public function test_al_eliminar_la_inscripcion_no_se_tocan_los_documentos_permanentes_de_la_persona(): void
    {
        $this->enroll($this->study);
        $permanent = Document::factory()->create([
            'person_id' => $this->user->person->id,
            'inscription_id' => null,
        ]);

        $this->withdraw($this->study);

        $this->assertNotNull(Document::find($permanent->id));
    }

    public function test_despues_de_eliminarla_el_alumno_puede_volver_a_inscribirse(): void
    {
        $this->enroll($this->study);
        $inscription = Inscription::firstOrFail();
        $this->withdraw($this->study);

        $this->enroll($this->transport);

        $this->assertSame(1, Inscription::withTrashed()->count(), 'Se restaura, no se crea otra');
        $this->assertFalse($inscription->fresh()->trashed());
        $this->assertTrue($inscription->events()->where('type', InscriptionEventType::InscripcionRestaurada)->exists());
        $this->assertSame(
            ScholarshipStatus::Borrador,
            $inscription->scholarships()->where('scholarship_id', $this->transport->id)->first()->status,
        );
    }

    public function test_volver_a_pedir_una_beca_retirada_la_deja_en_borrador(): void
    {
        $this->enroll($this->study);
        $this->enroll($this->transport);
        $this->withdraw($this->study);

        $this->enroll($this->study);

        $this->assertSame(2, InscriptionScholarship::count());
        $this->assertSame(
            ScholarshipStatus::Borrador,
            InscriptionScholarship::where('scholarship_id', $this->study->id)->first()->status,
        );
    }

    public function test_no_se_puede_dar_de_baja_una_beca_ya_decidida(): void
    {
        foreach ([ScholarshipStatus::Aprobada, ScholarshipStatus::Rechazada, ScholarshipStatus::Vencida] as $status) {
            $this->enroll($this->study);
            InscriptionScholarship::query()->update(['status' => $status]);

            $this->withdraw($this->study)->assertForbidden();

            $this->assertSame($status, InscriptionScholarship::first()->status);
        }
    }

    public function test_se_puede_dar_de_baja_en_revision_e_incompleta(): void
    {
        foreach ([ScholarshipStatus::EnRevision, ScholarshipStatus::Incompleta] as $status) {
            $this->enroll($this->study);
            InscriptionScholarship::query()->update(['status' => $status]);

            $this->withdraw($this->study)->assertRedirect(route('panel'));

            $this->assertSame(ScholarshipStatus::Retirada, InscriptionScholarship::first()->status);
        }
    }

    public function test_nadie_puede_dar_de_baja_la_beca_de_otro(): void
    {
        $this->enroll($this->study);
        $other = User::factory()->create();

        $this->withdraw($this->study, $other)->assertNotFound();

        $this->assertSame(ScholarshipStatus::Borrador, InscriptionScholarship::first()->status);
    }

    public function test_dar_de_baja_una_beca_que_no_se_pidio_da_404(): void
    {
        $this->withdraw($this->study)->assertNotFound();
    }

    /* ------------------------------ Lo que ve el alumno ------------------------------ */

    public function test_el_panel_ofrece_inscribirme_y_despues_darme_de_baja(): void
    {
        $this->actingAs($this->user)->get(route('panel'))
            ->assertSee('action="'.route('inscripciones.store', $this->study->code).'"', false)
            ->assertDontSee('Darme de baja');

        $this->enroll($this->study);

        $this->get(route('panel'))
            ->assertSee('Borrador')
            ->assertSee('Continuar')
            ->assertSee('Darme de baja')
            ->assertSee('action="'.route('inscripciones.destroy', $this->study->code).'"', false)
            ->assertSee('Seguí el estado de cada beca');
    }

    public function test_una_beca_retirada_vuelve_a_mostrarse_como_disponible(): void
    {
        $this->enroll($this->study);
        $this->enroll($this->transport);
        $this->withdraw($this->transport);

        $this->get(route('panel'))
            ->assertSee('action="'.route('inscripciones.store', $this->transport->code).'"', false)
            ->assertSee('action="'.route('inscripciones.destroy', $this->study->code).'"', false);
    }

    public function test_una_beca_aprobada_no_ofrece_darme_de_baja(): void
    {
        $this->enroll($this->study);
        InscriptionScholarship::query()->update(['status' => ScholarshipStatus::Aprobada]);

        $this->get(route('panel'))->assertSee('Aprobada')->assertDontSee('Darme de baja');
    }

    public function test_el_panel_muestra_el_mensaje_de_resultado(): void
    {
        $this->call->update(['opens_at' => now()->addWeek(), 'closes_at' => now()->addMonth()]);

        $this->followingRedirects()->enroll($this->study)->assertSee('La convocatoria no está abierta.');
    }
}
