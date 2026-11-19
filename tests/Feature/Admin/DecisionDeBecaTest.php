<?php

namespace Tests\Feature\Admin;

use App\Enums\DocumentStatus;
use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Mail\EstadoDeInscripcionCambiado;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * La decisión de un administrador sobre cada beca (aprobar, pedir correcciones, rechazar) con observación para
 * el alumno y nota interna, y lo que el alumno ve de eso.
 */
class DecisionDeBecaTest extends TestCase
{
    use RefreshDatabase;

    private Call $convocatoria;

    private User $alumno;

    private Inscription $inscripcion;

    private InscriptionScholarship $estudio;

    private ?User $adminPorDefecto = null;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);
        $this->convocatoria = Call::factory()->create();

        $this->alumno = User::factory()->withDni('30111222')->create(['email' => 'alumna@example.test']);
        $this->alumno->person->update(['first_name' => 'Ana', 'last_name' => 'Gómez']);

        $this->inscripcion = Inscription::factory()->create([
            'call_id' => $this->convocatoria->id,
            'applicant_person_id' => $this->alumno->person->id,
            'reference' => 'BEC-2026-000001',
            'submitted_at' => now(),
        ]);

        $this->estudio = $this->pedir('study', ScholarshipStatus::EnRevision);
    }

    private function pedir(string $codigo, ScholarshipStatus $estado): InscriptionScholarship
    {
        return InscriptionScholarship::factory()->withStatus($estado)->create([
            'inscription_id' => $this->inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', $codigo)->id,
        ]);
    }

    private function admin(string $email = 'admin@example.test'): User
    {
        return User::factory()->admin()->create(['email' => $email]);
    }

    private function decidir(InscriptionScholarship $beca, string $decision, ?string $observacion = null, ?string $nota = null, ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? ($this->adminPorDefecto ??= $this->admin()))->post(
            route('admin.becas.decidir', [$beca->inscription_id, $beca]),
            ['decision' => $decision, 'observation' => $observacion, 'internal_note' => $nota],
        );
    }

    /** El mismo administrador de siempre (para pedir varias pantallas en un mismo test sin repetir el email). */
    private function elAdmin(): User
    {
        return $this->adminPorDefecto ??= $this->admin();
    }

    /** Un documento del alumno en el estado indicado (por ejemplo, rechazado con su motivo). */
    private function documento(string $codigo, DocumentStatus $estado, ?string $motivo = null): Document
    {
        $documento = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', $codigo)->id,
            'person_id' => $this->alumno->person->id,
            'inscription_id' => null,
            'subject' => 'alumno',
        ]);
        $documento->forceFill(['status' => $estado, 'rejection_reason' => $motivo])->save();

        return $documento;
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->post(route('admin.becas.decidir', [$this->inscripcion, $this->estudio]), ['decision' => 'aprobada'])
            ->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede_decidir(): void
    {
        $this->seed(RoleSeeder::class);
        $otro = User::factory()->create()->assignRole(UserRole::Member);

        $this->decidir($this->estudio, 'aprobada', usuario: $otro)->assertForbidden();
        $this->decidir($this->estudio, 'aprobada', usuario: $this->alumno)->assertForbidden();

        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);
    }

    public function test_ver_inscripciones_no_alcanza_hace_falta_el_permiso_de_decidir(): void
    {
        $this->seed(RoleSeeder::class);
        $lector = User::factory()->create();
        $lector->givePermissionTo([UserPermission::AccederAlPanel->value, UserPermission::VerInscripciones->value]);

        $this->decidir($this->estudio, 'aprobada', usuario: $lector)->assertForbidden();
        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);

        $lector->givePermissionTo(UserPermission::DecidirBecas->value);
        $this->decidir($this->estudio, 'aprobada', usuario: $lector->fresh())->assertRedirect();
        $this->assertSame(ScholarshipStatus::Aprobada, $this->estudio->fresh()->status);
    }

    public function test_admin_y_superadmin_tienen_el_permiso(): void
    {
        $this->decidir($this->estudio, 'aprobada', usuario: User::factory()->superadmin()->create())->assertRedirect();
        $this->decidir($this->estudio, 'aprobada', usuario: $this->admin())->assertRedirect();
    }

    public function test_no_se_deciden_borradores_ni_retiradas(): void
    {
        $borrador = $this->pedir('transport', ScholarshipStatus::Borrador);
        $this->decidir($borrador, 'aprobada')->assertForbidden();
        $this->assertSame(ScholarshipStatus::Borrador, $borrador->fresh()->status);

        $retirada = InscriptionScholarship::factory()->withStatus(ScholarshipStatus::Retirada)->create([
            'inscription_id' => Inscription::factory()->create(['call_id' => $this->convocatoria->id])->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'study')->id,
        ]);
        $this->decidir($retirada, 'aprobada')->assertForbidden();
    }

    public function test_una_beca_de_otra_inscripcion_da_404(): void
    {
        $otra = Inscription::factory()->create(['call_id' => $this->convocatoria->id]);

        $this->actingAs($this->admin())
            ->post(route('admin.becas.decidir', [$otra, $this->estudio]), ['decision' => 'aprobada'])
            ->assertNotFound();

        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);
    }

    /* ------------------------------- Decidir --------------------------------- */

    public function test_aprobar_no_pide_observacion_y_guarda_quien_y_cuando(): void
    {
        $admin = $this->admin();

        $this->decidir($this->estudio, 'aprobada', usuario: $admin)
            ->assertRedirect(route('admin.inscripciones.ver', [$this->inscripcion, 'beca' => 'study']).'#beca-'.$this->estudio->id)
            ->assertSessionHas('status', 'Decisión guardada.');

        $beca = $this->estudio->fresh();
        $this->assertSame(ScholarshipStatus::Aprobada, $beca->status);
        $this->assertSame($admin->id, $beca->decided_by);
        $this->assertNotNull($beca->decided_at);
        $this->assertNull($beca->decision_reason);
    }

    public function test_aprobar_deja_el_evento_y_avisa_al_alumno_por_mail(): void
    {
        $admin = $this->admin();

        $this->decidir($this->estudio, 'aprobada', usuario: $admin);

        $evento = InscriptionEvent::where('type', InscriptionEventType::BecaDecidida)->sole();
        $this->assertSame($this->estudio->id, $evento->inscription_scholarship_id);
        $this->assertSame('en_revision', $evento->from_value);
        $this->assertSame('aprobada', $evento->to_value);
        $this->assertSame($admin->id, $evento->actor_id);
        $this->assertTrue($evento->visible_to_applicant);

        Mail::assertQueued(EstadoDeInscripcionCambiado::class, fn ($mail) => $mail->hasTo('alumna@example.test')
            && $mail->becaPedida->is($this->estudio)
            && $mail->becaPedida->status === ScholarshipStatus::Aprobada);
    }

    public function test_pedir_correcciones_exige_la_observacion(): void
    {
        $this->decidir($this->estudio, 'incompleta')->assertSessionHasErrors('observation');
        $this->decidir($this->estudio, 'incompleta', '   ')->assertSessionHasErrors('observation');

        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);
        $this->assertSame(0, InscriptionEvent::count());
        Mail::assertNothingQueued();
    }

    public function test_pedir_correcciones_guarda_la_observacion_la_deja_en_el_historial_y_avisa(): void
    {
        $this->decidir($this->estudio, 'incompleta', '  Falta el dorso del DNI  ');

        $beca = $this->estudio->fresh();
        $this->assertSame(ScholarshipStatus::Incompleta, $beca->status);
        $this->assertSame('Falta el dorso del DNI', $beca->decision_reason);

        $evento = InscriptionEvent::where('type', InscriptionEventType::CambiosPedidos)->sole();
        $this->assertSame('Falta el dorso del DNI', $evento->message);
        $this->assertTrue($evento->visible_to_applicant);

        Mail::assertQueued(EstadoDeInscripcionCambiado::class, 1);
    }

    public function test_rechazar_exige_el_motivo(): void
    {
        $this->decidir($this->estudio, 'rechazada')->assertSessionHasErrors('observation');
        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);

        $this->decidir($this->estudio, 'rechazada', 'Los ingresos superan el tope');

        $beca = $this->estudio->fresh();
        $this->assertSame(ScholarshipStatus::Rechazada, $beca->status);
        $this->assertSame('Los ingresos superan el tope', $beca->decision_reason);
        $this->assertSame(1, InscriptionEvent::where('type', InscriptionEventType::BecaDecidida)->count());
    }

    public function test_la_observacion_tiene_tope(): void
    {
        $this->decidir($this->estudio, 'rechazada', str_repeat('a', 1001))->assertSessionHasErrors('observation');
    }

    public function test_no_se_puede_decidir_cualquier_estado(): void
    {
        foreach (['en_revision', 'borrador', 'retirada', 'xyz', ''] as $invalida) {
            $this->decidir($this->estudio, $invalida, 'algo')->assertSessionHasErrors('decision');
        }

        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);
    }

    public function test_la_nota_interna_se_guarda_y_si_queda_vacia_se_borra(): void
    {
        $this->decidir($this->estudio, 'aprobada', nota: '  Se divide con su hermano  ');
        $this->assertSame('Se divide con su hermano', $this->estudio->fresh()->admin_note);

        $this->decidir($this->estudio, 'rechazada', 'Sin vínculo', nota: '   ');
        $this->assertNull($this->estudio->fresh()->admin_note);
    }

    public function test_se_puede_volver_a_decidir_y_vale_la_ultima(): void
    {
        $this->decidir($this->estudio, 'aprobada', usuario: $this->admin('primera@example.test'));
        $segundo = $this->admin('segundo@example.test');
        $this->decidir($this->estudio, 'rechazada', 'Me equivoqué: tiene otra beca', usuario: $segundo);

        $beca = $this->estudio->fresh();
        $this->assertSame(ScholarshipStatus::Rechazada, $beca->status);
        $this->assertSame($segundo->id, $beca->decided_by);

        $ultimo = InscriptionEvent::latest('id')->first();
        $this->assertSame('aprobada', $ultimo->from_value);
        $this->assertSame('rechazada', $ultimo->to_value);
    }

    public function test_guardar_de_nuevo_solo_con_otra_nota_no_repite_evento_ni_mail(): void
    {
        $primero = $this->admin('primero@example.test');
        $this->decidir($this->estudio, 'incompleta', 'Falta el dorso', 'nota 1', $primero);

        $segundo = $this->admin('segundo@example.test');
        $this->decidir($this->estudio, 'incompleta', 'Falta el dorso', 'nota 2', $segundo);

        $beca = $this->estudio->fresh();
        $this->assertSame('nota 2', $beca->admin_note);
        $this->assertSame($primero->id, $beca->decided_by);
        $this->assertSame(1, InscriptionEvent::count());
        Mail::assertQueued(EstadoDeInscripcionCambiado::class, 1);
    }

    public function test_cambiar_solo_la_observacion_si_avisa_al_alumno(): void
    {
        $this->decidir($this->estudio, 'incompleta', 'Falta el dorso');
        $this->decidir($this->estudio, 'incompleta', 'Falta el dorso y el frente');

        $this->assertSame(2, InscriptionEvent::count());
        Mail::assertQueued(EstadoDeInscripcionCambiado::class, 2);
    }

    public function test_decidir_una_beca_no_toca_la_otra(): void
    {
        $transporte = $this->pedir('transport', ScholarshipStatus::EnRevision);

        $this->decidir($this->estudio, 'aprobada');

        $this->assertSame(ScholarshipStatus::EnRevision, $transporte->fresh()->status);
        $this->assertNull($transporte->fresh()->decided_by);
    }

    /* ------------------------------- La pantalla ------------------------------ */

    public function test_el_detalle_muestra_el_formulario_con_tres_botones_a_quien_puede_decidir(): void
    {
        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertSee(route('admin.becas.decidir', [$this->inscripcion, $this->estudio]), false)
            ->assertSee('Observación para el alumno')
            ->assertSee('Nota interna')
            ->assertSeeInOrder(['Aprobar', 'Pedir correcciones', 'Rechazar']);
    }

    public function test_el_detalle_no_muestra_quien_decidio_y_el_formulario_viene_con_lo_ultimo_guardado(): void
    {
        $this->decidir($this->estudio, 'incompleta', 'Falta el dorso', 'Llamar a la madre', $this->admin('revisora@example.test'));

        $this->actingAs($this->admin('otro@example.test'))->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertDontSee('Última decisión')
            ->assertDontSee('revisora@example.test')
            ->assertSee('Falta el dorso')
            ->assertSee('Llamar a la madre');
    }

    public function test_la_decision_va_al_final_de_la_ficha_despues_de_revisar_todo(): void
    {
        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertSeeInOrder(['id="alumno"', 'id="documentos"', 'Decisión · ']);
    }

    public function test_el_detalle_no_ofrece_decidir_un_borrador(): void
    {
        $this->pedir('transport', ScholarshipStatus::Borrador);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', [$this->inscripcion, 'beca' => 'transport']))
            ->assertOk()
            ->assertSee('todavía no fue enviada');
    }

    public function test_quien_solo_puede_ver_lee_la_observacion_y_la_nota_pero_no_ve_los_botones(): void
    {
        $this->decidir($this->estudio, 'rechazada', 'Por los ingresos', 'Ojo con el hermano');
        $this->seed(RoleSeeder::class);
        $lector = User::factory()->create();
        $lector->givePermissionTo([UserPermission::AccederAlPanel->value, UserPermission::VerInscripciones->value]);

        $this->actingAs($lector)->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertSee('Por los ingresos')
            ->assertSee('Ojo con el hermano')
            ->assertDontSee(route('admin.becas.decidir', [$this->inscripcion, $this->estudio]), false);
    }

    public function test_un_error_de_validacion_se_muestra_solo_en_el_formulario_de_esa_beca(): void
    {
        $this->pedir('transport', ScholarshipStatus::EnRevision);
        $admin = $this->admin();
        $detalle = route('admin.inscripciones.ver', $this->inscripcion);

        $this->actingAs($admin)->from($detalle)
            ->post(route('admin.becas.decidir', [$this->inscripcion, $this->estudio]), ['beca' => $this->estudio->id, 'decision' => 'rechazada'])
            ->assertRedirect($detalle.'?beca=study#beca-'.$this->estudio->id);

        $html = $this->actingAs($admin)->get($detalle)->getContent();

        $this->assertSame(1, substr_count($html, 'Escribí la observación para el alumno'));
    }

    public function test_el_listado_muestra_quien_reviso(): void
    {
        $this->decidir($this->estudio, 'aprobada', usuario: $this->admin('revisora@example.test'));

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertOk()->assertSee('Revisada por')->assertSee('revisora@example.test');
    }

    /* ------------------------------- Lo que ve el alumno ------------------------------- */

    public function test_el_alumno_ve_la_observacion_en_su_panel_pero_no_la_nota_interna(): void
    {
        $this->decidir($this->estudio, 'incompleta', 'Falta el dorso del DNI', 'Nota solo para admins');

        $this->actingAs($this->alumno)->get(route('panel'))
            ->assertOk()
            ->assertSee('Observación de la Oficina de Becas')
            ->assertSee('Falta el dorso del DNI')
            ->assertSee('Incompleta')
            ->assertDontSee('Nota solo para admins')
            ->assertDontSee('admin@example.test');
    }

    public function test_el_alumno_ve_el_motivo_si_la_rechazaron(): void
    {
        $this->decidir($this->estudio, 'rechazada', 'Los ingresos superan el tope');

        $this->actingAs($this->alumno)->get(route('panel'))
            ->assertOk()->assertSee('Los ingresos superan el tope')->assertSee('Rechazada');
    }

    public function test_la_observacion_vieja_no_se_muestra_si_vuelve_a_estar_en_revision(): void
    {
        $this->decidir($this->estudio, 'incompleta', 'Falta el dorso del DNI');
        $this->estudio->fresh()->forceFill(['status' => ScholarshipStatus::EnRevision])->save();

        $this->actingAs($this->alumno)->get(route('panel'))
            ->assertOk()->assertDontSee('Falta el dorso del DNI');
    }

    public function test_con_correcciones_pedidas_el_alumno_las_ve_arriba_de_cada_paso_y_puede_editar(): void
    {
        $this->decidir($this->estudio, 'incompleta', 'Subí de nuevo el DNI');

        $this->actingAs($this->alumno)->get(route('inscripcion.identidad'))
            ->assertOk()
            ->assertSee('La Oficina de Becas pidió correcciones')
            ->assertSee('Subí de nuevo el DNI');
    }

    public function test_el_alumno_no_ve_el_cartel_de_correcciones_si_no_hay(): void
    {
        $this->estudio->forceFill(['status' => ScholarshipStatus::Borrador])->save();

        $this->actingAs($this->alumno)->get(route('inscripcion.identidad'))
            ->assertOk()->assertDontSee('pidió correcciones');
    }

    /* --------------------- Documentos rechazados y correcciones --------------------- */

    public function test_no_se_puede_aprobar_con_documentos_rechazados_y_se_avisa_en_la_ventana(): void
    {
        $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');

        $this->decidir($this->estudio, 'aprobada')
            ->assertRedirect(route('admin.inscripciones.ver', [$this->inscripcion, 'beca' => 'study']).'#beca-'.$this->estudio->id)
            ->assertSessionHas('error');

        $this->assertStringContainsString('No se puede aprobar: hay 1 documento rechazado', session('error'));
        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_documentos_sin_revisar_no_impiden_aprobar(): void
    {
        $this->documento('dni_front', DocumentStatus::Pendiente);

        $this->decidir($this->estudio, 'aprobada')->assertSessionMissing('error');

        $this->assertSame(ScholarshipStatus::Aprobada, $this->estudio->fresh()->status);
    }

    public function test_si_se_corrige_el_documento_y_se_aprueba_ya_se_puede_aprobar_la_beca(): void
    {
        $documento = $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');
        $documento->forceFill(['status' => DocumentStatus::Aprobado, 'rejection_reason' => null])->save();

        $this->decidir($this->estudio, 'aprobada')->assertSessionMissing('error');

        $this->assertSame(ScholarshipStatus::Aprobada, $this->estudio->fresh()->status);
    }

    public function test_se_puede_rechazar_la_beca_aunque_haya_documentos_rechazados(): void
    {
        $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');

        $this->decidir($this->estudio, 'rechazada', 'No cumple los requisitos')->assertSessionMissing('error');

        $this->assertSame(ScholarshipStatus::Rechazada, $this->estudio->fresh()->status);
    }

    public function test_pedir_correcciones_con_documentos_rechazados_no_exige_observacion_y_arma_la_lista_sola(): void
    {
        $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');
        $this->documento('dni_back', DocumentStatus::Rechazado, 'Está cortado');

        $this->decidir($this->estudio, 'incompleta')->assertSessionHasNoErrors();

        $beca = $this->estudio->fresh();
        $this->assertSame(ScholarshipStatus::Incompleta, $beca->status);
        $this->assertSame("Documentos para corregir:\n- DNI (frente): Está borroso\n- DNI (dorso): Está cortado", $beca->decision_reason);

        // Un solo mail con toda la lista, no uno por documento.
        Mail::assertQueued(EstadoDeInscripcionCambiado::class, 1);
    }

    public function test_el_comentario_del_administrador_se_suma_a_la_lista_y_no_se_duplica_al_volver_a_guardar(): void
    {
        $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');

        $this->decidir($this->estudio, 'incompleta', 'Subilo de nuevo con buena luz');
        $beca = $this->estudio->fresh();

        $this->assertSame("Subilo de nuevo con buena luz\n\nDocumentos para corregir:\n- DNI (frente): Está borroso", $beca->decision_reason);
        // El formulario vuelve a mostrar solo lo que escribió el administrador.
        $this->assertSame('Subilo de nuevo con buena luz', $beca->comentarioDelAdministrador());

        // Guardar otra vez con el mismo comentario no cambia nada para el alumno: sin evento ni mail nuevos.
        $this->decidir($this->estudio->fresh(), 'incompleta', $beca->comentarioDelAdministrador());

        $this->assertSame($beca->decision_reason, $this->estudio->fresh()->decision_reason);
        $this->assertSame(1, InscriptionEvent::where('type', InscriptionEventType::CambiosPedidos)->count());
        Mail::assertQueued(EstadoDeInscripcionCambiado::class, 1);
    }

    public function test_la_lista_nombra_a_la_persona_solo_cuando_no_es_el_alumno(): void
    {
        $madre = Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'Díaz']);
        HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcion->id,
            'person_id' => $madre->id,
            'relationship' => HouseholdRelationship::Madre,
        ]);
        $doc = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'dni_front')->id,
            'person_id' => $madre->id,
            'inscription_id' => null,
            'subject' => 'madre',
        ]);
        $doc->forceFill(['status' => DocumentStatus::Rechazado, 'rejection_reason' => 'Ilegible'])->save();

        $this->decidir($this->estudio, 'incompleta');

        $this->assertStringContainsString('- DNI (frente) de Marta Díaz: Ilegible', $this->estudio->fresh()->decision_reason);
    }

    public function test_pedir_correcciones_sin_documentos_rechazados_sigue_exigiendo_la_observacion(): void
    {
        $this->documento('dni_front', DocumentStatus::Pendiente);

        $this->decidir($this->estudio, 'incompleta')->assertSessionHasErrors('observation');
    }

    public function test_decidir_borra_la_marca_de_corregida(): void
    {
        $this->estudio->forceFill(['corrected_at' => now()])->save();

        $this->decidir($this->estudio, 'incompleta', 'Falta algo');

        $this->assertNull($this->estudio->fresh()->corrected_at);
    }

    public function test_la_ficha_avisa_de_los_rechazados_y_no_deja_aprobar(): void
    {
        $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');

        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertSee('Hay 1 documento rechazado.')
            ->assertSee('El alumno no puede corregirlos hasta que le pidas correcciones')
            ->assertSee('Al pedir correcciones, al mail y al panel del alumno se le agrega')
            ->assertSee('DNI (frente): Está borroso')
            ->assertSee('No se puede aprobar mientras haya documentos rechazados.');
    }

    public function test_la_ficha_avisa_cuando_el_alumno_corrigio(): void
    {
        $this->estudio->forceFill(['corrected_at' => now()])->save();

        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertSee('El alumno corrigió esta inscripción el '.now()->format('d/m/Y'));
    }

    public function test_sin_rechazados_ni_correcciones_la_ficha_no_muestra_avisos(): void
    {
        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertDontSee('documento rechazado')
            ->assertDontSee('El alumno corrigió');
    }

    public function test_el_listado_marca_con_signo_las_que_tienen_rechazados_y_con_etiqueta_las_corregidas(): void
    {
        $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');

        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.estudio'))
            ->assertOk()
            ->assertSee('Tiene documentos rechazados: falta pedir correcciones al alumno');

        // Una vez que se pidieron las correcciones ya no hay nada pendiente de hacer: sin signo.
        $this->decidir($this->estudio, 'incompleta');
        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.estudio'))
            ->assertDontSee('title="Tiene documentos rechazados');

        // Cuando el alumno corrige y reenvía, aparece "Corregida" y se puede filtrar.
        $this->estudio->fresh()->forceFill(['status' => ScholarshipStatus::EnRevision, 'corrected_at' => now()])->save();
        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.estudio'))->assertSee('Corregida');
        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.estudio', ['corregida' => 'si']))->assertSee('BEC-2026-000001');
    }

    public function test_el_filtro_de_corregidas_solo_trae_las_corregidas(): void
    {
        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.estudio', ['corregida' => 'si']))
            ->assertOk()->assertDontSee('BEC-2026-000001');

        $this->estudio->forceFill(['corrected_at' => now()])->save();

        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.estudio', ['corregida' => 'si']))
            ->assertOk()->assertSee('BEC-2026-000001');
    }

    public function test_el_inicio_cuenta_las_corregidas_y_enlaza_al_listado(): void
    {
        $this->estudio->forceFill(['corrected_at' => now()])->save();

        $this->actingAs($this->elAdmin())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('1 corregida por el alumno, esperando revisión')
            ->assertSee(e(route('admin.inscripciones.estudio', ['estado' => 'en_revision', 'corregida' => 'si'])), false);
    }

    public function test_un_documento_rechazado_que_solo_pide_estudio_no_frena_la_aprobacion_de_transporte(): void
    {
        $transporte = $this->pedir('transport', ScholarshipStatus::EnRevision);
        // El plan de estudios lo pide Estudio, no Transporte.
        $this->documento('study_plan', DocumentStatus::Rechazado, 'Falta firma');

        $this->decidir($transporte, 'aprobada')->assertSessionMissing('error');
        $this->assertSame(ScholarshipStatus::Aprobada, $transporte->fresh()->status);

        // En cambio a Estudio sí le frena.
        $this->decidir($this->estudio, 'aprobada')->assertSessionHas('error');
        $this->assertSame(ScholarshipStatus::EnRevision, $this->estudio->fresh()->status);
    }

    public function test_un_documento_rechazado_que_piden_las_dos_becas_frena_a_las_dos(): void
    {
        $transporte = $this->pedir('transport', ScholarshipStatus::EnRevision);
        $this->documento('dni_front', DocumentStatus::Rechazado, 'Está borroso');

        $this->decidir($transporte, 'aprobada')->assertSessionHas('error');
        $this->decidir($this->estudio, 'aprobada')->assertSessionHas('error');
    }

    public function test_al_pedir_correcciones_de_transporte_la_lista_no_incluye_lo_de_estudio(): void
    {
        $transporte = $this->pedir('transport', ScholarshipStatus::EnRevision);
        $this->documento('study_plan', DocumentStatus::Rechazado, 'Falta firma');
        $this->documento('dni_back', DocumentStatus::Rechazado, 'Está cortado');

        $this->decidir($transporte, 'incompleta');

        $razon = $transporte->fresh()->decision_reason;
        $this->assertStringContainsString('- DNI (dorso): Está cortado', $razon);
        $this->assertStringNotContainsString('Plan de estudios', $razon);
    }

    public function test_despues_de_decidir_vuelve_a_la_ficha_de_esa_beca(): void
    {
        $transporte = $this->pedir('transport', ScholarshipStatus::EnRevision);

        $this->decidir($transporte, 'aprobada')
            ->assertRedirect(route('admin.inscripciones.ver', [$this->inscripcion, 'beca' => 'transport']).'#beca-'.$transporte->id);
    }

    public function test_el_listado_abre_la_ficha_de_la_beca_del_listado(): void
    {
        $this->pedir('transport', ScholarshipStatus::EnRevision);

        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.transporte'))
            ->assertOk()
            ->assertSee(route('admin.inscripciones.ver', [$this->inscripcion, 'beca' => 'transport']), false);
        $this->actingAs($this->elAdmin())->get(route('admin.inscripciones.estudio'))
            ->assertOk()
            ->assertSee(route('admin.inscripciones.ver', [$this->inscripcion, 'beca' => 'study']), false);
    }
}
