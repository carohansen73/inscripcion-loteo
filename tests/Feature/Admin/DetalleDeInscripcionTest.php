<?php

namespace Tests\Feature\Admin;

use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\Institution;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Detalle de una inscripción en el panel de administración, y la descarga de sus documentos por un administrador.
 */
class DetalleDeInscripcionTest extends TestCase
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

    /**
     * Una inscripción ya "enviada" (con número y fecha) con una beca en el estado indicado.
     *
     * @param  array<string, mixed>  $persona  datos del alumno
     * @param  array<string, mixed>  $datos  datos de la inscripción
     */
    private function inscripcion(
        ScholarshipStatus $estado = ScholarshipStatus::EnRevision,
        string $beca = 'study',
        array $persona = [],
        array $datos = [],
        ?Call $convocatoria = null,
        ?Person $alumno = null,
    ): Inscription {
        $inscripcion = Inscription::factory()->create($datos + [
            'call_id' => ($convocatoria ?? $this->convocatoria)->id,
            'applicant_person_id' => ($alumno ?? Person::factory()->complete()->create($persona))->id,
            'reference' => 'BEC-2026-'.str_pad((string) ++$this->numero, 6, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
        ]);

        InscriptionScholarship::factory()->withStatus($estado)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', $beca)->id,
        ]);

        return $inscripcion;
    }

    private function familiar(Inscription $inscripcion, HouseholdRelationship $vinculo, ?Person $persona = null, array $datos = []): HouseholdMember
    {
        return HouseholdMember::factory()->create($datos + [
            'inscription_id' => $inscripcion->id,
            'person_id' => ($persona ?? Person::factory()->complete()->create())->id,
            'relationship' => $vinculo,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function ver(Inscription $inscripcion, ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->admin())->get(route('admin.inscripciones.ver', $inscripcion));
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.inscripciones.ver', $this->inscripcion()))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_entra(): void
    {
        $this->seed(RoleSeeder::class);
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->ver($this->inscripcion(), $alumno)->assertForbidden();
    }

    public function test_entrar_al_panel_no_alcanza_hace_falta_el_permiso_de_ver_inscripciones(): void
    {
        $this->seed(RoleSeeder::class);
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);
        $inscripcion = $this->inscripcion();

        $this->ver($inscripcion, $usuario)->assertForbidden();

        $usuario->givePermissionTo(UserPermission::VerInscripciones->value);
        $this->ver($inscripcion, $usuario->fresh())->assertOk();
    }

    public function test_los_borradores_y_las_retiradas_no_se_pueden_ver(): void
    {
        $admin = $this->admin();

        $this->ver($this->inscripcion(ScholarshipStatus::Borrador), $admin)->assertForbidden();
        $this->ver($this->inscripcion(ScholarshipStatus::Retirada), $admin)->assertForbidden();
    }

    public function test_una_inscripcion_con_una_beca_enviada_y_otra_en_borrador_se_ve(): void
    {
        $inscripcion = $this->inscripcion(ScholarshipStatus::Aprobada);
        InscriptionScholarship::factory()->withStatus(ScholarshipStatus::Borrador)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'transport')->id,
        ]);

        $this->ver($inscripcion)->assertOk()->assertSee('Aprobada');
    }

    public function test_una_inscripcion_que_no_existe_da_404(): void
    {
        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', 99999))->assertNotFound();
    }

    /* ------------------------------- Contenido -------------------------------- */

    public function test_muestra_los_datos_del_alumno_y_de_sus_estudios(): void
    {
        $institucion = Institution::factory()->create(['name' => 'Instituto Sol']);
        $inscripcion = $this->inscripcion(
            ScholarshipStatus::EnRevision,
            'study',
            ['first_name' => 'Ana', 'last_name' => 'Gómez', 'document_number' => '40123456'],
            ['career' => 'Enfermería', 'institution_id' => $institucion->id, 'housing' => 'alquila', 'has_vehicle' => false, 'reference' => 'BEC-2026-000777'],
        );

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Ana Gómez')
            ->assertSee('40123456')
            ->assertSee('BEC-2026-000777')
            ->assertSee('Enfermería')
            ->assertSee('Instituto Sol')
            ->assertSee('Alquila')
            ->assertSee('En revisión');
    }

    public function test_el_listado_enlaza_al_detalle(): void
    {
        $inscripcion = $this->inscripcion();

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertSee(route('admin.inscripciones.ver', $inscripcion), false);
    }

    public function test_suma_los_ingresos_de_la_familia_y_del_alumno(): void
    {
        $inscripcion = $this->inscripcion(datos: ['declared_income' => 20000]);
        $this->familiar($inscripcion, HouseholdRelationship::Madre, datos: ['declared_income' => 100000, 'occupation' => 'Docente']);
        $this->familiar($inscripcion, HouseholdRelationship::Padre, datos: ['declared_income' => 50000.5]);

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Docente')
            ->assertSee('$ 150.000,50')   // familia
            ->assertSee('$ 20.000,00')    // alumno
            ->assertSee('$ 170.000,50');  // total
    }

    public function test_un_familiar_ausente_muestra_el_motivo_y_no_suma(): void
    {
        $inscripcion = $this->inscripcion();
        $this->familiar($inscripcion, HouseholdRelationship::Madre, datos: ['declared_income' => 80000]);
        HouseholdMember::factory()->absent()->create([
            'inscription_id' => $inscripcion->id,
            'relationship' => HouseholdRelationship::Padre,
            'declared_income' => 999999,
        ]);

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Figura como ausente: Falleció')
            ->assertSee('$ 80.000,00')
            ->assertDontSee('999.999');
    }

    public function test_lista_los_hijos(): void
    {
        $inscripcion = $this->inscripcion();
        $this->familiar($inscripcion, HouseholdRelationship::Madre);
        $this->familiar($inscripcion, HouseholdRelationship::Hijo, Person::factory()->complete()->create(['first_name' => 'Tomás', 'last_name' => 'Ruiz']));

        $this->ver($inscripcion)->assertOk()->assertSee('Hijos del alumno (1)')->assertSee('Tomás Ruiz');
    }

    public function test_muestra_los_hermanos_que_comparten_madre_o_padre(): void
    {
        $madre = Person::factory()->complete()->create();
        $inscripcion = $this->inscripcion(persona: ['first_name' => 'Lucía', 'last_name' => 'Pérez']);
        $this->familiar($inscripcion, HouseholdRelationship::Madre, $madre);

        $hermano = $this->inscripcion(persona: ['first_name' => 'Mateo', 'last_name' => 'Pérez']);
        $this->familiar($hermano, HouseholdRelationship::Madre, $madre);

        $ajeno = $this->inscripcion(persona: ['first_name' => 'Julia', 'last_name' => 'Otra']);
        $this->familiar($ajeno, HouseholdRelationship::Madre);

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Hermanos')
            ->assertSee('Mateo Pérez')
            ->assertSee('comparten: Madre o tutora')
            ->assertDontSee('Julia Otra');
    }

    public function test_no_muestra_como_hermano_a_quien_no_envio_o_es_de_otra_convocatoria(): void
    {
        $madre = Person::factory()->complete()->create();
        $inscripcion = $this->inscripcion();
        $this->familiar($inscripcion, HouseholdRelationship::Madre, $madre);

        $borrador = $this->inscripcion(ScholarshipStatus::Borrador, persona: ['first_name' => 'Borrador', 'last_name' => 'Hermano']);
        $this->familiar($borrador, HouseholdRelationship::Madre, $madre);

        $otroAnio = $this->inscripcion(persona: ['first_name' => 'Antiguo', 'last_name' => 'Hermano'], convocatoria: Call::factory()->create());
        $this->familiar($otroAnio, HouseholdRelationship::Madre, $madre);

        $this->ver($inscripcion)->assertOk()->assertDontSee('Hermanos')->assertDontSee('Hermano');
    }

    public function test_muestra_las_otras_convocatorias_del_mismo_alumno(): void
    {
        $alumno = Person::factory()->complete()->create();
        $inscripcion = $this->inscripcion(alumno: $alumno);
        $anterior = $this->inscripcion(ScholarshipStatus::Aprobada, alumno: $alumno, convocatoria: Call::factory()->create(['year' => 2021]));
        $borrador = $this->inscripcion(ScholarshipStatus::Borrador, alumno: $alumno, convocatoria: Call::factory()->create(['year' => 2022]));

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Otras convocatorias del alumno')
            ->assertSee('2021 · '.$anterior->reference)
            ->assertSee(route('admin.inscripciones.ver', $anterior), false)
            ->assertDontSee($borrador->reference);
    }

    public function test_la_ficha_no_muestra_el_historial_de_cambios_ni_quien_actuo(): void
    {
        $inscripcion = $this->inscripcion();
        InscriptionEvent::factory()->create([
            'inscription_id' => $inscripcion->id,
            'type' => InscriptionEventType::CambioDeEstado,
            'from_value' => 'borrador',
            'to_value' => 'en_revision',
            'message' => 'Enviada por el alumno',
            'actor_id' => User::factory()->create(['email' => 'quien.actuo@example.test'])->id,
        ]);

        // El historial vive en Auditoría (solo con el permiso `ver_auditoria`), no en la ficha.
        $this->ver($inscripcion)->assertOk()
            ->assertDontSee('Historial de cambios')
            ->assertDontSee('Enviada por el alumno')
            ->assertDontSee('quien.actuo@example.test');
    }

    public function test_el_texto_del_alumno_sale_escapado(): void
    {
        $inscripcion = $this->inscripcion(datos: ['applicant_note' => '<script>alert(1)</script>']);

        $this->ver($inscripcion)->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    /* ------------------------------- Documentos -------------------------------- */

    private function subirDni(Inscription $inscripcion, string $codigo = 'dni_front'): Document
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

    public function test_los_documentos_muestran_lo_subido_con_enlace_y_lo_que_falta(): void
    {
        $inscripcion = $this->inscripcion();
        $frente = $this->subirDni($inscripcion, 'dni_front');

        $this->ver($inscripcion)->assertOk()
            ->assertSee('DNI (frente)')
            ->assertSee(route('documentos.mostrar', $frente), false)
            ->assertSee('Falta (obligatorio)');
    }

    public function test_un_admin_descarga_un_documento_de_una_inscripcion_enviada(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = $this->subirDni($inscripcion);

        $this->actingAs($this->admin())->get(route('documentos.mostrar', $documento))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_un_admin_descarga_un_documento_anual_de_una_inscripcion_enviada(): void
    {
        $inscripcion = $this->inscripcion();
        $documento = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'enrollment_certificate')->id,
            'person_id' => $inscripcion->applicant_person_id,
            'inscription_id' => $inscripcion->id,
        ]);
        Storage::disk('local')->put($documento->path, '%PDF-1.4 contenido');

        $this->actingAs($this->admin())->get(route('documentos.mostrar', $documento))->assertOk();
    }

    public function test_un_admin_no_descarga_documentos_de_un_borrador(): void
    {
        $borrador = $this->inscripcion(ScholarshipStatus::Borrador);
        $documento = $this->subirDni($borrador);

        $this->actingAs($this->admin())->get(route('documentos.mostrar', $documento))->assertNotFound();
    }

    public function test_un_admin_descarga_el_dni_permanente_de_un_familiar_de_una_inscripcion_enviada(): void
    {
        $inscripcion = $this->inscripcion();
        $madre = $this->familiar($inscripcion, HouseholdRelationship::Madre)->person;
        $documento = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'dni_front')->id,
            'person_id' => $madre->id,
            'inscription_id' => null,
        ]);
        Storage::disk('local')->put($documento->path, '%PDF-1.4 contenido');

        $this->actingAs($this->admin())->get(route('documentos.mostrar', $documento))->assertOk();
    }

    public function test_un_documento_de_alguien_sin_inscripcion_enviada_no_se_descarga(): void
    {
        $suelta = Person::factory()->complete()->create();
        $documento = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'dni_front')->id,
            'person_id' => $suelta->id,
            'inscription_id' => null,
        ]);
        Storage::disk('local')->put($documento->path, '%PDF-1.4 contenido');

        $this->actingAs($this->admin())->get(route('documentos.mostrar', $documento))->assertNotFound();
    }

    public function test_sin_el_permiso_de_ver_inscripciones_no_se_descargan_documentos_ajenos(): void
    {
        $this->seed(RoleSeeder::class);
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);
        $documento = $this->subirDni($this->inscripcion());

        $this->actingAs($usuario)->get(route('documentos.mostrar', $documento))->assertNotFound();
    }

    public function test_un_alumno_no_descarga_el_documento_de_otro(): void
    {
        $documento = $this->subirDni($this->inscripcion());
        $otro = User::factory()->create();

        $this->actingAs($otro)->get(route('documentos.mostrar', $documento))->assertNotFound();
    }
}
