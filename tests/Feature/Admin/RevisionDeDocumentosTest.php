<?php

namespace Tests\Feature\Admin;

use App\Enums\DocumentStatus;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Revisión de documentos desde el detalle de una inscripción (aprobar o rechazar con motivo), y la regla
 * de que el alumno no reemplaza un documento aprobado.
 */
class RevisionDeDocumentosTest extends TestCase
{
    use RefreshDatabase;

    private Call $convocatoria;

    private int $numero = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);

        $this->convocatoria = Call::factory()->create();
    }

    private function inscripcion(ScholarshipStatus $estado = ScholarshipStatus::EnRevision): Inscription
    {
        $inscripcion = Inscription::factory()->create([
            'call_id' => $this->convocatoria->id,
            'applicant_person_id' => Person::factory()->complete()->create(['first_name' => 'Ana', 'last_name' => 'Gómez'])->id,
            'reference' => 'BEC-2026-'.str_pad((string) ++$this->numero, 6, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
        ]);

        InscriptionScholarship::factory()->withStatus($estado)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'study')->id,
        ]);

        return $inscripcion;
    }

    private function documento(Inscription $inscripcion, string $codigo = 'dni_front'): Document
    {
        $documento = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', $codigo)->id,
            'person_id' => $inscripcion->applicant_person_id,
            'inscription_id' => null,
            'subject' => 'alumno',
        ]);
        Storage::disk('local')->put($documento->path, '%PDF-1.4 contenido');

        return $documento;
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function aprobar(Inscription $inscripcion, Document $documento, ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? $this->admin())
            ->post(route('admin.documentos.aprobar', [$inscripcion, $documento]));
    }

    private function rechazar(Inscription $inscripcion, Document $documento, string $motivo, ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? $this->admin())
            ->post(route('admin.documentos.rechazar', [$inscripcion, $documento]), ['reason' => $motivo]);
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->post(route('admin.documentos.aprobar', [$inscripcion, $documento]))->assertRedirect(route('login'));
        $this->post(route('admin.documentos.rechazar', [$inscripcion, $documento]), ['reason' => 'borroso'])->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede_revisar(): void
    {
        $this->seed(RoleSeeder::class);
        $alumno = User::factory()->create()->assignRole(UserRole::Member);
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->aprobar($inscripcion, $documento, $alumno)->assertForbidden();
        $this->rechazar($inscripcion, $documento, 'borroso', $alumno)->assertForbidden();

        $this->assertSame(DocumentStatus::Pendiente, $documento->fresh()->status);
    }

    public function test_ver_inscripciones_no_alcanza_hace_falta_el_permiso_de_revisar(): void
    {
        $this->seed(RoleSeeder::class);
        $lector = User::factory()->create();
        $lector->givePermissionTo([UserPermission::AccederAlPanel->value, UserPermission::VerInscripciones->value]);
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->aprobar($inscripcion, $documento, $lector)->assertForbidden();
        $this->assertSame(DocumentStatus::Pendiente, $documento->fresh()->status);

        $lector->givePermissionTo(UserPermission::RevisarDocumentos->value);
        $this->aprobar($inscripcion, $documento, $lector->fresh())->assertRedirect();
        $this->assertSame(DocumentStatus::Aprobado, $documento->fresh()->status);
    }

    public function test_admin_y_superadmin_tienen_el_permiso(): void
    {
        $inscripcion = $this->inscripcion();

        $this->aprobar($inscripcion, $this->documento($inscripcion), User::factory()->superadmin()->create())->assertRedirect();
        $this->aprobar($inscripcion, $this->documento($inscripcion, 'dni_back'), $this->admin())->assertRedirect();
    }

    public function test_no_se_revisan_documentos_de_un_borrador(): void
    {
        $borrador = $this->inscripcion(ScholarshipStatus::Borrador);
        $documento = $this->documento($borrador);

        $this->aprobar($borrador, $documento)->assertForbidden();
        $this->rechazar($borrador, $documento, 'borroso')->assertForbidden();
        $this->assertSame(DocumentStatus::Pendiente, $documento->fresh()->status);
    }

    public function test_un_documento_de_otra_inscripcion_da_404(): void
    {
        $inscripcion = $this->inscripcion();
        $deOtra = $this->documento($this->inscripcion());

        $this->aprobar($inscripcion, $deOtra)->assertNotFound();
        $this->assertSame(DocumentStatus::Pendiente, $deOtra->fresh()->status);
    }

    public function test_un_documento_de_alguien_sin_inscripcion_enviada_no_se_revisa(): void
    {
        $inscripcion = $this->inscripcion();
        $suelto = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'dni_front')->id,
            'person_id' => Person::factory()->complete()->create()->id,
            'inscription_id' => null,
        ]);

        $this->aprobar($inscripcion, $suelto)->assertForbidden();
    }

    /* ------------------------------- Aprobar --------------------------------- */

    public function test_aprobar_guarda_quien_cuando_y_deja_el_evento(): void
    {
        $admin = $this->admin();
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->aprobar($inscripcion, $documento, $admin)
            ->assertRedirect(route('admin.inscripciones.ver', $inscripcion).'#documentos')
            ->assertSessionHas('status', 'Documento aprobado.');

        $documento->refresh();
        $this->assertSame(DocumentStatus::Aprobado, $documento->status);
        $this->assertSame($admin->id, $documento->reviewed_by);
        $this->assertNotNull($documento->reviewed_at);
        $this->assertNull($documento->rejection_reason);

        $evento = InscriptionEvent::where('inscription_id', $inscripcion->id)->where('type', InscriptionEventType::DocumentoRevisado)->sole();
        $this->assertSame('pendiente', $evento->from_value);
        $this->assertSame('aprobado', $evento->to_value);
        $this->assertSame($admin->id, $evento->actor_id);
        $this->assertFalse($evento->visible_to_applicant);
        $this->assertStringContainsString('DNI (frente) de Ana Gómez', $evento->message);
    }

    /* ------------------------------- Rechazar -------------------------------- */

    public function test_rechazar_pide_un_motivo(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->rechazar($inscripcion, $documento, '')->assertSessionHasErrors('reason');
        $this->rechazar($inscripcion, $documento, 'no')->assertSessionHasErrors('reason');
        $this->rechazar($inscripcion, $documento, str_repeat('a', 501))->assertSessionHasErrors('reason');

        $this->assertSame(DocumentStatus::Pendiente, $documento->fresh()->status);
        $this->assertSame(0, InscriptionEvent::where('type', InscriptionEventType::DocumentoRevisado)->count());
    }

    public function test_rechazar_guarda_el_motivo_y_lo_deja_en_el_historial(): void
    {
        $admin = $this->admin();
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->rechazar($inscripcion, $documento, '  La foto está borrosa  ', $admin)
            ->assertRedirect()
            ->assertSessionHas('status', 'Documento rechazado.');

        $documento->refresh();
        $this->assertSame(DocumentStatus::Rechazado, $documento->status);
        $this->assertSame('La foto está borrosa', $documento->rejection_reason);
        $this->assertSame($admin->id, $documento->reviewed_by);

        $evento = InscriptionEvent::where('type', InscriptionEventType::DocumentoRevisado)->sole();
        $this->assertSame('rechazado', $evento->to_value);
        $this->assertStringContainsString('La foto está borrosa', $evento->message);
    }

    public function test_se_puede_cambiar_de_opinion_y_aprobar_borra_el_motivo(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->rechazar($inscripcion, $documento, 'No se lee');
        $this->aprobar($inscripcion, $documento);

        $documento->refresh();
        $this->assertSame(DocumentStatus::Aprobado, $documento->status);
        $this->assertNull($documento->rejection_reason);
        $this->assertSame(2, InscriptionEvent::where('type', InscriptionEventType::DocumentoRevisado)->count());
    }

    /* ------------------------------- La pantalla ------------------------------ */

    public function test_el_detalle_muestra_los_botones_a_quien_puede_revisar(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $inscripcion))
            ->assertOk()
            ->assertSee('1 documento sin revisar.')
            ->assertSee('Sin revisar')
            ->assertSee(route('admin.documentos.aprobar', [$inscripcion, $documento]), false)
            ->assertSee(route('admin.documentos.rechazar', [$inscripcion, $documento]), false);
    }

    public function test_el_detalle_no_muestra_los_botones_a_quien_solo_puede_ver(): void
    {
        $this->seed(RoleSeeder::class);
        $lector = User::factory()->create();
        $lector->givePermissionTo([UserPermission::AccederAlPanel->value, UserPermission::VerInscripciones->value]);
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->actingAs($lector)->get(route('admin.inscripciones.ver', $inscripcion))
            ->assertOk()
            ->assertSee('Sin revisar')
            ->assertDontSee(route('admin.documentos.aprobar', [$inscripcion, $documento]), false);
    }

    public function test_el_detalle_muestra_el_estado_y_el_motivo_pero_no_quien_reviso_ni_cuando(): void
    {
        $revisora = User::factory()->admin()->create(['email' => 'revisora@example.test']);
        $inscripcion = $this->inscripcion();
        $this->rechazar($inscripcion, $this->documento($inscripcion), 'Falta el dorso', $revisora);

        // Ni el administrador ni el superadmin lo ven en la ficha: queda en Auditoría.
        foreach ([$this->admin(), User::factory()->superadmin()->create()] as $usuario) {
            $this->actingAs($usuario)->get(route('admin.inscripciones.ver', $inscripcion))
                ->assertOk()
                ->assertSee('Rechazado')
                ->assertSee('Motivo: Falta el dorso')
                ->assertSee('No hay documentos sin revisar.')
                ->assertDontSee('revisora@example.test')
                ->assertDontSee('Historial de cambios');
        }
    }

    public function test_al_revisar_vuelve_a_la_ficha_de_la_beca_desde_la_que_se_reviso(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);

        $this->actingAs($this->admin())
            ->post(route('admin.documentos.aprobar', [$inscripcion, $documento]), ['beca' => 'transport'])
            ->assertRedirect(route('admin.inscripciones.ver', [$inscripcion, 'beca' => 'transport']).'#documentos');

        // Sin indicar, vuelve a la ficha de siempre.
        $otro = $this->documento($inscripcion, 'dni_back');
        $this->actingAs($this->admin())
            ->post(route('admin.documentos.aprobar', [$inscripcion, $otro]))
            ->assertRedirect(route('admin.inscripciones.ver', $inscripcion).'#documentos');
    }

    public function test_el_motivo_sale_escapado(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = $this->documento($inscripcion);
        $this->rechazar($inscripcion, $documento, '<script>alert(1)</script>');

        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $inscripcion))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    /* --------------------- Lo que puede hacer el alumno después --------------------- */

    private function alumnoConDni(): array
    {
        $usuario = User::factory()->withDni('30111222')->create();
        app(InscriptionService::class)->enroll($usuario, Scholarship::firstWhere('code', 'study'));

        $pedido = collect($this->actingAs($usuario)->getJson('/api/inscription/documents?step=identidad')->json('data'))
            ->first(fn ($p) => $p['name'] === 'DNI (frente)' && $p['subject'] === 'alumno');

        $pdf = fn () => UploadedFile::fake()->createWithContent('dni.pdf', "%PDF-1.4\n".str_repeat('a', 2048)."\n%%EOF");

        $this->actingAs($usuario)->postJson('/api/inscription/documents', ['key' => $pedido['key'], 'archivo' => $pdf()])->assertCreated();

        return [$usuario, $pedido['key'], $pdf, Document::firstOrFail()];
    }

    public function test_el_alumno_no_puede_reemplazar_ni_sacar_un_documento_aprobado(): void
    {
        [$usuario, $clave, $pdf, $documento] = $this->alumnoConDni();
        $documento->forceFill(['status' => DocumentStatus::Aprobado])->save();

        $this->actingAs($usuario)->postJson('/api/inscription/documents', ['key' => $clave, 'archivo' => $pdf()])
            ->assertUnprocessable()->assertJsonValidationErrors('clave');

        $this->actingAs($usuario)->deleteJson('/api/inscription/documents/'.$documento->id)
            ->assertUnprocessable()->assertJsonValidationErrors('document');

        $this->assertNotNull($documento->fresh());
        Storage::disk('local')->assertExists($documento->path);
    }

    public function test_el_alumno_puede_reemplazar_un_documento_rechazado_y_el_nuevo_vuelve_a_revisarse(): void
    {
        [$usuario, $clave, $pdf, $documento] = $this->alumnoConDni();
        $documento->forceFill(['status' => DocumentStatus::Rechazado, 'rejection_reason' => 'borroso'])->save();

        $this->actingAs($usuario)->postJson('/api/inscription/documents', ['key' => $clave, 'archivo' => $pdf()])
            ->assertCreated()
            ->assertJsonPath('data.document.status', 'pendiente');

        $nuevo = Document::sole();
        $this->assertNotSame($documento->id, $nuevo->id);
        $this->assertSame(DocumentStatus::Pendiente, $nuevo->status);
        $this->assertNull($nuevo->rejection_reason);
    }

    public function test_la_api_del_alumno_trae_el_estado_y_el_motivo_solo_si_fue_rechazado(): void
    {
        [$usuario, , , $documento] = $this->alumnoConDni();
        $pedir = fn () => collect($this->actingAs($usuario)->getJson('/api/inscription/documents?step=identidad')->json('data'))
            ->first(fn ($p) => $p['document'] !== null)['document'];

        $this->assertSame(['pendiente', null], [$pedir()['status'], $pedir()['rejection_reason']]);

        $documento->forceFill(['status' => DocumentStatus::Rechazado, 'rejection_reason' => 'borroso'])->save();
        $this->assertSame(['rechazado', 'borroso'], [$pedir()['status'], $pedir()['rejection_reason']]);

        $documento->forceFill(['status' => DocumentStatus::Aprobado])->save();
        $this->assertSame(['aprobado', null], [$pedir()['status'], $pedir()['rejection_reason']]);
    }

    public function test_el_alumno_puede_sacar_un_documento_sin_revisar(): void
    {
        [$usuario, , , $documento] = $this->alumnoConDni();

        $this->actingAs($usuario)->deleteJson('/api/inscription/documents/'.$documento->id)->assertNoContent();
    }
}
