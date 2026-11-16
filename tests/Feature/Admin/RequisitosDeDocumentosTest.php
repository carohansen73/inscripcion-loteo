<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\DocumentStage;
use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use App\Enums\ScholarshipType;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Models\Inscription;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\DocumentosService;
use App\Services\InscriptionService;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Requisitos de documentos desde el panel: qué se pide a cada beca, a quién y en qué paso. Va por usuario: el superadmin
 * da el permiso `gestionar_requisitos` a quien corresponda.
 */
class RequisitosDeDocumentosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([RoleSeeder::class, ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);
    }

    private function conPermiso(): User
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::GestionarRequisitos->value);

        return $admin;
    }

    private function requisito(string $beca, string $documento, DocumentSubject $sujeto, ?FormStep $paso = null, DocumentStage $etapa = DocumentStage::Inscripcion): DocumentRequirement
    {
        return DocumentRequirement::query()
            ->whereHas('scholarship', fn ($q) => $q->where('code', $beca))
            ->whereHas('documentType', fn ($q) => $q->where('code', $documento))
            ->where('subject', $sujeto->value)
            ->where('stage', $etapa->value)
            ->when($paso, fn ($q) => $q->where('step', $paso->value))
            ->firstOrFail();
    }

    private function tipo(string $codigo): DocumentType
    {
        return DocumentType::where('code', $codigo)->firstOrFail();
    }

    /**
     * Un cuerpo válido para agregar un requisito de Estudio, "Otros documentos" para el alumno en el paso Estudios.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datosNuevos(array $cambios = []): array
    {
        return $cambios + [
            'document_type_id' => $this->tipo('study_plan')->id,
            'lugar' => 'transport|alumno|estudios',
            'is_required' => '1',
            'applies_to' => 'siempre',
            'help_text' => '',
            'sort' => '',
        ];
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $r = $this->requisito('study', 'dni_front', DocumentSubject::Alumno);

        $this->get(route('admin.requisitos.index'))->assertRedirect(route('login'));
        $this->post(route('admin.requisitos.guardar'))->assertRedirect(route('login'));
        $this->put(route('admin.requisitos.actualizar', $r))->assertRedirect(route('login'));
        $this->delete(route('admin.requisitos.eliminar', $r))->assertRedirect(route('login'));
    }

    public function test_un_alumno_y_un_admin_sin_el_permiso_no_entran_a_nada(): void
    {
        $r = $this->requisito('study', 'dni_front', DocumentSubject::Alumno);

        foreach ([User::factory()->create()->assignRole(UserRole::Member), User::factory()->admin()->create()] as $usuario) {
            $this->actingAs($usuario)->get(route('admin.requisitos.index'))->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.requisitos.nuevo'))->assertForbidden();
            $this->actingAs($usuario)->post(route('admin.requisitos.guardar'), $this->datosNuevos())->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.requisitos.editar', $r))->assertForbidden();
            $this->actingAs($usuario)->put(route('admin.requisitos.actualizar', $r), ['applies_to' => 'siempre'])->assertForbidden();
            $this->actingAs($usuario)->delete(route('admin.requisitos.eliminar', $r))->assertForbidden();
        }

        $this->assertDatabaseHas('document_requirements', ['id' => $r->id]);
    }

    public function test_el_administrador_no_lo_trae_pero_se_le_puede_dar_y_el_superadmin_lo_tiene(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertFalse($admin->can(UserPermission::GestionarRequisitos->value));
        $this->assertContains(UserPermission::GestionarRequisitos, UserPermission::asignables());

        $this->actingAs(User::factory()->superadmin()->create())
            ->put(route('admin.usuarios.permisos.guardar', $admin), ['permisos' => [UserPermission::GestionarRequisitos->value]])
            ->assertSessionHas('status');

        $this->actingAs($admin->fresh())->get(route('admin.requisitos.index'))->assertOk();
        $this->actingAs(User::factory()->superadmin()->create())->get(route('admin.requisitos.index'))->assertOk();
    }

    public function test_el_menu_muestra_el_enlace_solo_a_quien_tiene_el_permiso(): void
    {
        $this->actingAs($this->conPermiso())->get(route('admin.dashboard'))->assertSee(route('admin.requisitos.index'), false);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertDontSee(route('admin.requisitos.index'), false);
    }

    /* -------------------------------- Listado -------------------------------- */

    public function test_muestra_los_de_estudio_por_defecto_en_el_orden_del_formulario_y_al_final_el_seguimiento(): void
    {
        $this->actingAs($this->conPermiso())->get(route('admin.requisitos.index'))
            ->assertOk()
            ->assertSee('Constancia de inscripción o de alumno regular')
            ->assertSeeInOrder(['Tus datos', 'Estudios', 'Madre o tutora', 'Padre o tutor', 'Información extra', 'Seguimiento de mitad de año']);
    }

    public function test_cambia_de_beca(): void
    {
        $this->actingAs($this->conPermiso())->get(route('admin.requisitos.index', ['beca' => 'transport']))
            ->assertOk()
            ->assertSee('Madre, padre o tutor')
            ->assertDontSee('Información extra');
    }

    public function test_una_beca_invalida_se_rechaza(): void
    {
        $this->actingAs($this->conPermiso())->get(route('admin.requisitos.index', ['beca' => 'otra']))->assertSessionHasErrors('beca');
    }

    public function test_no_ofrece_eliminar_el_comprobante_de_ausencia(): void
    {
        $total = DocumentRequirement::whereHas('scholarship', fn ($q) => $q->where('code', 'study'))->count();
        $ausencia = DocumentRequirement::whereHas('scholarship', fn ($q) => $q->where('code', 'study'))
            ->whereHas('documentType', fn ($q) => $q->where('code', DocumentosService::COMPROBANTE_DE_AUSENCIA))->count();

        $html = $this->actingAs($this->conPermiso())->get(route('admin.requisitos.index'))->getContent();

        $this->assertGreaterThan(0, $ausencia);
        $this->assertSame($total - $ausencia, substr_count($html, 'name="_method" value="DELETE"'));
    }

    /* --------------------------------- Agregar --------------------------------- */

    public function test_agrega_un_requisito_de_la_inscripcion_con_su_paso(): void
    {
        $this->actingAs($this->conPermiso())->post(route('admin.requisitos.guardar'), $this->datosNuevos([
            'is_required' => '0', 'applies_to' => 'renovacion', 'help_text' => '  Con sello  ', 'sort' => 99,
        ]))->assertRedirect(route('admin.requisitos.index', ['beca' => 'transport']))->assertSessionHas('status');

        $r = $this->requisito('transport', 'study_plan', DocumentSubject::Alumno, FormStep::Estudios);
        $this->assertSame(DocumentStage::Inscripcion, $r->stage);
        $this->assertFalse($r->is_required);
        $this->assertSame('renovacion', $r->applies_to->value);
        $this->assertSame('Con sello', $r->help_text);
        $this->assertSame(99, $r->sort);
    }

    public function test_sin_orden_va_al_final_y_sin_ayuda_queda_vacia(): void
    {
        $maximo = (int) DocumentRequirement::max('sort');

        $this->actingAs($this->conPermiso())->post(route('admin.requisitos.guardar'), $this->datosNuevos());

        $r = $this->requisito('transport', 'study_plan', DocumentSubject::Alumno, FormStep::Estudios);
        $this->assertSame($maximo + 1, $r->sort);
        $this->assertNull($r->help_text);
    }

    public function test_solo_acepta_combinaciones_que_el_formulario_tiene(): void
    {
        $admin = $this->conPermiso();

        foreach ([
            'study|madre|identidad',     // la madre se carga en su propio paso
            'study|alumno|madre',        // el alumno no está en el paso de la madre
            'transport|hijo|identidad',  // Transporte no tiene hijos
            'transport|alumno|extra',    // Transporte no tiene paso "extra"
            'study|madre|progenitor',    // "progenitor" es solo de Transporte
            'inventada|alumno|identidad',
            'study|alumno',
            '',
        ] as $lugar) {
            $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['lugar' => $lugar]))->assertSessionHasErrors('lugar');
        }

        $this->assertNull(DocumentRequirement::where('document_type_id', $this->tipo('study_plan')->id)->whereHas('scholarship', fn ($q) => $q->where('code', 'transport'))->first());
    }

    public function test_acepta_todas_las_combinaciones_que_ofrece(): void
    {
        $admin = $this->conPermiso();
        // Un tipo distinto por combinación: el mismo documento no se repite para la misma persona en la misma beca.
        $tipos = [];

        foreach (ScholarshipType::cases() as $beca) {
            foreach ($beca->lugaresParaDocumentos() as $lugar) {
                $tipo = DocumentType::factory()->create();
                $tipos[] = $tipo->id;

                $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos([
                    'document_type_id' => $tipo->id,
                    'lugar' => $beca->value.'|'.$lugar['sujeto']->value.'|'.$lugar['paso']->value,
                ]))->assertSessionHasNoErrors();
            }
        }

        $this->assertCount(10, $tipos);
        $this->assertSame(10, DocumentRequirement::whereIn('document_type_id', $tipos)->count());
    }

    public function test_no_se_repite_el_mismo_documento_para_la_misma_persona_y_beca(): void
    {
        // El DNI (frente) del alumno de Estudio ya se pide.
        $antes = DocumentRequirement::count();

        $this->actingAs($this->conPermiso())->post(route('admin.requisitos.guardar'), $this->datosNuevos([
            'document_type_id' => $this->tipo('dni_front')->id,
            'lugar' => 'study|alumno|extra',
        ]))->assertSessionHasErrors('document_type_id');

        $this->assertSame($antes, DocumentRequirement::count());
    }

    public function test_el_mismo_documento_se_puede_pedir_a_otra_persona_o_en_otra_beca(): void
    {
        $tipo = $this->tipo('study_plan');
        $admin = $this->conPermiso();

        // study_plan ya se pide al alumno de Estudio; a la madre de Estudio y al alumno de Transporte, no.
        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['document_type_id' => $tipo->id, 'lugar' => 'study|madre|madre']))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['document_type_id' => $tipo->id, 'lugar' => 'transport|alumno|identidad']))->assertSessionHasNoErrors();
    }

    public function test_valida_el_resto_de_los_datos(): void
    {
        $admin = $this->conPermiso();

        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['document_type_id' => 99999]))->assertSessionHasErrors('document_type_id');
        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['document_type_id' => '']))->assertSessionHasErrors('document_type_id');
        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['applies_to' => 'nunca']))->assertSessionHasErrors('applies_to');
        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['help_text' => str_repeat('a', 501)]))->assertSessionHasErrors('help_text');
        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['sort' => -1]))->assertSessionHasErrors('sort');
        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['sort' => 70000]))->assertSessionHasErrors('sort');
    }

    public function test_la_pantalla_de_agregar_ofrece_los_documentos_y_los_lugares_por_beca(): void
    {
        $this->actingAs($this->conPermiso())->get(route('admin.requisitos.nuevo'))
            ->assertOk()
            ->assertSee('Plan de estudios')
            ->assertSee('<optgroup label="Beca de Estudio">', false)
            ->assertSee('<optgroup label="Beca de Transporte">', false)
            ->assertSee('value="study|madre|madre"', false)
            ->assertSee('value="transport|padre|progenitor"', false)
            ->assertDontSee('value="study|madre|identidad"', false);
    }

    /* ---------------------------------- Editar ---------------------------------- */

    public function test_la_pantalla_de_editar_dice_cual_es_y_no_deja_cambiar_a_quien_ni_el_paso(): void
    {
        $r = $this->requisito('study', 'enrollment_certificate', DocumentSubject::Alumno, FormStep::Estudios);

        $this->actingAs($this->conPermiso())->get(route('admin.requisitos.editar', $r))
            ->assertOk()
            ->assertSee('Constancia de inscripción o de alumno regular · Alumno · paso Estudios · Beca de Estudio')
            ->assertDontSee('name="lugar"', false)
            ->assertDontSee('name="document_type_id"', false);
    }

    public function test_cambia_obligatorio_cuando_ayuda_y_orden(): void
    {
        $r = $this->requisito('study', 'enrollment_certificate', DocumentSubject::Alumno, FormStep::Estudios);

        $this->actingAs($this->conPermiso())
            ->put(route('admin.requisitos.actualizar', $r), ['is_required' => '0', 'applies_to' => 'renovacion', 'help_text' => 'Del año en curso', 'sort' => 55])
            ->assertRedirect(route('admin.requisitos.index', ['beca' => 'study']))
            ->assertSessionHas('status');

        $r->refresh();
        $this->assertFalse($r->is_required);
        $this->assertSame('renovacion', $r->applies_to->value);
        $this->assertSame('Del año en curso', $r->help_text);
        $this->assertSame(55, $r->sort);
    }

    public function test_a_quien_y_el_paso_no_se_cambian_aunque_lleguen(): void
    {
        $r = $this->requisito('study', 'enrollment_certificate', DocumentSubject::Alumno, FormStep::Estudios);
        $otro = $this->tipo('income_proof');

        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.actualizar', $r), [
            'is_required' => '1', 'applies_to' => 'siempre', 'lugar' => 'study|madre|madre', 'document_type_id' => $otro->id, 'subject' => 'madre', 'step' => 'madre',
        ]);

        $r->refresh();
        $this->assertSame(DocumentSubject::Alumno, $r->subject);
        $this->assertSame(FormStep::Estudios, $r->step);
        $this->assertSame('enrollment_certificate', $r->documentType->code);
    }

    public function test_guardar_sin_tocar_nada_no_choca_ni_se_asienta(): void
    {
        $r = $this->requisito('study', 'enrollment_certificate', DocumentSubject::Alumno, FormStep::Estudios);

        $this->actingAs($this->conPermiso())
            ->put(route('admin.requisitos.actualizar', $r), ['is_required' => '1', 'applies_to' => 'siempre', 'help_text' => '', 'sort' => $r->sort])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, AuditLog::count());
    }

    /* --------------------------------- Eliminar --------------------------------- */

    public function test_elimina_un_requisito_y_los_documentos_ya_subidos_quedan(): void
    {
        $r = $this->requisito('study', 'income_proof', DocumentSubject::Alumno, FormStep::Extra);
        $documento = Document::factory()->create(['document_type_id' => $r->document_type_id]);

        $this->actingAs($this->conPermiso())->delete(route('admin.requisitos.eliminar', $r))
            ->assertRedirect(route('admin.requisitos.index', ['beca' => 'study']))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('document_requirements', ['id' => $r->id]);
        $this->assertDatabaseHas('documents', ['id' => $documento->id]);
    }

    public function test_no_elimina_el_comprobante_de_ausencia(): void
    {
        foreach ([DocumentSubject::Madre, DocumentSubject::Padre] as $sujeto) {
            $r = $this->requisito('study', DocumentosService::COMPROBANTE_DE_AUSENCIA, $sujeto);

            $this->actingAs($this->conPermiso())->delete(route('admin.requisitos.eliminar', $r))->assertSessionHas('error');

            $this->assertDatabaseHas('document_requirements', ['id' => $r->id]);
        }
    }

    public function test_el_comprobante_de_ausencia_si_se_puede_dejar_de_exigir(): void
    {
        $r = $this->requisito('study', DocumentosService::COMPROBANTE_DE_AUSENCIA, DocumentSubject::Madre);

        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.actualizar', $r), ['is_required' => '0', 'applies_to' => 'siempre'])->assertSessionHas('status');

        $this->assertFalse($r->fresh()->is_required);
    }

    /* -------------------- Efecto en lo que ve y tiene que subir el alumno -------------------- */

    private function inscripcionDeEstudio(): Inscription
    {
        Call::factory()->create();
        $alumno = User::factory()->withDni('30111222')->create();
        $alumno->person->update(['birth_date' => '2000-01-01']);
        app(InscriptionService::class)->enroll($alumno, Scholarship::firstWhere('code', 'study'));

        return $alumno->person->inscriptions()->firstOrFail();
    }

    private function faltantes(Inscription $inscripcion): array
    {
        return app(DocumentosService::class)->faltantes($inscripcion)->map(fn ($pedido) => $pedido->tipo->code.':'.$pedido->sujeto->value)->all();
    }

    public function test_dejar_de_exigir_un_documento_lo_saca_de_lo_que_le_falta_al_alumno(): void
    {
        $inscripcion = $this->inscripcionDeEstudio();
        $this->assertContains('dni_front:alumno', $this->faltantes($inscripcion));

        $r = $this->requisito('study', 'dni_front', DocumentSubject::Alumno);
        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.actualizar', $r), ['is_required' => '0', 'applies_to' => 'siempre']);

        $this->assertNotContains('dni_front:alumno', $this->faltantes($inscripcion));
        $this->assertContains('dni_front:madre', $this->faltantes($inscripcion), 'el de la madre sigue pidiéndose');
    }

    public function test_pasar_a_obligatorio_un_documento_opcional_se_lo_pide_al_alumno(): void
    {
        $inscripcion = $this->inscripcionDeEstudio();
        $this->assertNotContains('other:alumno', $this->faltantes($inscripcion), 'es opcional');

        $r = $this->requisito('study', 'other', DocumentSubject::Alumno, FormStep::Extra);
        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.actualizar', $r), ['is_required' => '1', 'applies_to' => 'siempre']);

        $this->assertContains('other:alumno', $this->faltantes($inscripcion));
    }

    public function test_un_requisito_nuevo_aparece_en_el_paso_elegido(): void
    {
        $inscripcion = $this->inscripcionDeEstudio();
        $tipo = DocumentType::factory()->ofInscription()->create(['name' => 'Certificado de residencia', 'code' => 'residencia']);

        $this->actingAs($this->conPermiso())->post(route('admin.requisitos.guardar'), $this->datosNuevos([
            'document_type_id' => $tipo->id, 'lugar' => 'study|alumno|estudios',
        ]))->assertSessionHasNoErrors();

        $pedidos = app(DocumentosService::class)->pedidos($inscripcion, FormStep::Estudios)->map(fn ($p) => $p->tipo->code)->all();

        $this->assertContains('residencia', $pedidos);
        $this->assertContains('residencia:alumno', $this->faltantes($inscripcion));
        $this->assertNotContains('residencia', app(DocumentosService::class)->pedidos($inscripcion, FormStep::Identidad)->map(fn ($p) => $p->tipo->code)->all());
    }

    public function test_eliminar_un_requisito_deja_de_pedirselo_al_alumno(): void
    {
        $inscripcion = $this->inscripcionDeEstudio();
        $r = $this->requisito('study', 'enrollment_certificate', DocumentSubject::Alumno, FormStep::Estudios);
        $this->assertContains('enrollment_certificate:alumno', $this->faltantes($inscripcion));

        $this->actingAs($this->conPermiso())->delete(route('admin.requisitos.eliminar', $r));

        $this->assertNotContains('enrollment_certificate:alumno', $this->faltantes($inscripcion));
    }

    /* ------------------------------- Auditoría ------------------------------- */

    public function test_agregar_cambiar_y_eliminar_quedan_en_la_auditoria_y_se_explican(): void
    {
        $admin = $this->conPermiso();
        $tipo = DocumentType::factory()->ofInscription()->create(['name' => 'Certificado de residencia', 'code' => 'residencia']);

        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), $this->datosNuevos(['document_type_id' => $tipo->id, 'lugar' => 'study|alumno|estudios', 'sort' => 7]));
        $nuevo = $this->requisito('study', 'residencia', DocumentSubject::Alumno, FormStep::Estudios);
        $this->actingAs($admin)->put(route('admin.requisitos.actualizar', $nuevo), ['is_required' => '0', 'applies_to' => 'renovacion', 'help_text' => 'Reciente', 'sort' => 8]);
        $this->actingAs($admin)->delete(route('admin.requisitos.eliminar', $nuevo));

        $this->assertEquals(
            [AuditEvent::RequisitoCreado, AuditEvent::RequisitoModificado, AuditEvent::RequisitoEliminado],
            AuditLog::orderBy('id')->get()->pluck('event')->all(),
        );
        $this->assertSame($admin->id, AuditLog::first()->actor_id);

        $servicio = app(AuditoriaService::class);
        $frases = AuditLog::orderBy('id')->get()->map(fn (AuditLog $registro) => $servicio->describir($registro))->all();

        $this->assertSame('Agregó el requisito: Certificado de residencia · Alumno · paso Estudios · Beca de Estudio.', $frases[0]);
        $this->assertStringContainsString('Obligatorio: sí → no', $frases[1]);
        $this->assertStringContainsString('Se pide: siempre → solo en la renovación', $frases[1]);
        $this->assertStringContainsString('Ayuda: — → Reciente', $frases[1]);
        $this->assertStringContainsString('Orden: 7 → 8', $frases[1]);
        $this->assertSame('Eliminó el requisito: Certificado de residencia · Alumno · paso Estudios · Beca de Estudio.', $frases[2]);
    }
}
