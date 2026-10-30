<?php

namespace Tests\Feature;

use App\Enums\DocumentOwner;
use App\Enums\DocumentStatus;
use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\Institution;
use App\Models\PaymentAccount;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * El esquema de docs/PROPUESTA-ARQUITECTURA.md §3: modelos, relaciones y garantías de la base.
 */
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_factory_crea_su_modelo(): void
    {
        foreach ([
            Person::class, Scholarship::class, Call::class, Institution::class, DocumentType::class,
            DocumentRequirement::class, Inscription::class, InscriptionScholarship::class,
            HouseholdMember::class, PaymentAccount::class, Document::class, InscriptionEvent::class,
        ] as $model) {
            $this->assertTrue($model::factory()->create()->exists, "La factory de {$model} no creó el registro");
        }
    }

    public function test_una_inscripcion_pertenece_a_una_persona_y_a_una_convocatoria_y_pide_becas(): void
    {
        $inscription = Inscription::factory()->create();
        $study = InscriptionScholarship::factory()->for($inscription)->create();

        $this->assertInstanceOf(Person::class, $inscription->applicant);
        $this->assertInstanceOf(Call::class, $inscription->call);
        $this->assertTrue($inscription->scholarships->contains($study));
        $this->assertTrue($inscription->applicant->inscriptions->contains($inscription));
    }

    public function test_una_beca_pedida_nace_en_borrador_y_guarda_el_estado_en_espanol(): void
    {
        $requested = InscriptionScholarship::factory()->create();

        $this->assertSame(ScholarshipStatus::Borrador, $requested->status);

        $requested->forceFill(['status' => ScholarshipStatus::EnRevision])->save();

        $this->assertSame('en_revision', DB::table('inscription_scholarships')->value('status'));
        $this->assertSame(ScholarshipStatus::EnRevision, $requested->fresh()->status);
    }

    public function test_una_persona_no_puede_tener_dos_inscripciones_en_la_misma_convocatoria(): void
    {
        $inscription = Inscription::factory()->create();

        $this->expectException(QueryException::class);

        Inscription::factory()->create([
            'applicant_person_id' => $inscription->applicant_person_id,
            'call_id' => $inscription->call_id,
        ]);
    }

    public function test_una_inscripcion_no_puede_pedir_dos_veces_la_misma_beca(): void
    {
        $requested = InscriptionScholarship::factory()->create();

        $this->expectException(QueryException::class);

        InscriptionScholarship::factory()->create([
            'inscription_id' => $requested->inscription_id,
            'scholarship_id' => $requested->scholarship_id,
        ]);
    }

    public function test_el_mismo_documento_de_identidad_no_se_repite_en_personas(): void
    {
        Person::factory()->create(['document_number' => '30111222']);

        $this->expectException(QueryException::class);

        Person::factory()->create(['document_number' => '30111222']);
    }

    public function test_nada_se_borra_en_cascada(): void
    {
        $inscription = Inscription::factory()->create();

        $this->expectException(QueryException::class);

        // La persona tiene una inscripción: la base no deja borrarla de verdad.
        $inscription->applicant()->forceDelete();
    }

    public function test_personas_inscripciones_y_documentos_se_borran_de_forma_logica(): void
    {
        $inscription = Inscription::factory()->create();
        $document = Document::factory()->create();

        $inscription->delete();
        $document->delete();

        $this->assertSoftDeleted($inscription);
        $this->assertSoftDeleted($document);
        $this->assertNotNull(Inscription::withTrashed()->find($inscription->id));
    }

    public function test_el_cbu_se_guarda_cifrado_y_no_sale_en_json(): void
    {
        $account = PaymentAccount::factory()->create(['cbu' => '0140000000000000000000']);

        $stored = DB::table('payment_accounts')->value('cbu');

        $this->assertNotSame('0140000000000000000000', $stored);
        $this->assertSame('0140000000000000000000', $account->fresh()->cbu);
        $this->assertArrayNotHasKey('cbu', $account->fresh()->toArray());
    }

    public function test_la_inscripcion_puede_tener_cuenta_de_cobro_que_apunta_a_un_documento(): void
    {
        $document = Document::factory()->create();
        $account = PaymentAccount::factory()->create(['document_id' => $document->id]);
        $inscription = Inscription::factory()->create();

        $inscription->forceFill(['payment_account_id' => $account->id])->save();

        $this->assertTrue($inscription->fresh()->paymentAccount->is($account));
        $this->assertTrue($account->document->is($document));
    }

    public function test_un_integrante_ausente_no_tiene_persona(): void
    {
        $absent = HouseholdMember::factory()->absent()->create();

        $this->assertNull($absent->person_id);
        $this->assertTrue($absent->is_absent);
        $this->assertSame(HouseholdRelationship::Madre, $absent->relationship);
    }

    public function test_los_tipos_de_documento_y_los_documentos_usan_enums_en_espanol(): void
    {
        $type = DocumentType::factory()->ofInscription()->create();
        $document = Document::factory()->create(['document_type_id' => $type->id]);

        $this->assertSame(DocumentOwner::Inscripcion, $type->owner);
        $this->assertSame(DocumentStatus::Pendiente, $document->status);
    }

    public function test_los_eventos_guardan_el_tipo_y_no_tienen_fecha_de_modificacion(): void
    {
        $event = InscriptionEvent::factory()->create(['type' => InscriptionEventType::BecaDecidida]);

        $this->assertSame('beca_decidida', DB::table('inscription_events')->value('type'));
        $this->assertNotNull($event->created_at);
        $this->assertNull($event->updated_at);
    }

    public function test_la_convocatoria_esta_abierta_solo_entre_sus_fechas(): void
    {
        $this->assertTrue(Call::factory()->create()->isOpen());
        $this->assertFalse(Call::factory()->closed()->create()->isOpen());
        $this->assertFalse(Call::factory()->notOpenYet()->create()->isOpen());
    }

    public function test_el_seguimiento_esta_abierto_solo_entre_sus_fechas(): void
    {
        $this->assertTrue(Call::factory()->followUpOpen()->create()->isFollowUpOpen());
        $this->assertFalse(Call::factory()->create()->isFollowUpOpen(), 'Sin fechas está cerrado');
        $this->assertFalse(Call::factory()->followUpOpen()->create()->isFollowUpOpen(now()->addMonth()));
        $this->assertFalse(Call::factory()->followUpOpen()->create()->isFollowUpOpen(now()->subWeek()));
    }

    public function test_un_requisito_no_se_repite_para_la_misma_beca_tipo_y_sujeto(): void
    {
        $requirement = DocumentRequirement::factory()->create();

        $this->expectException(QueryException::class);

        DocumentRequirement::factory()->create([
            'scholarship_id' => $requirement->scholarship_id,
            'document_type_id' => $requirement->document_type_id,
            'subject' => $requirement->subject,
        ]);
    }

    public function test_el_usuario_ya_no_guarda_el_dni_y_su_persona_si(): void
    {
        $user = User::factory()->withDni('30111222')->create();

        $this->assertFalse(Schema::hasColumn('users', 'dni'));
        $this->assertSame('30111222', $user->person->document_number);
    }

    public function test_al_iniciar_sesion_se_registra_el_ultimo_acceso(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->last_login_at);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertNotNull($user->fresh()->last_login_at);
    }
}
