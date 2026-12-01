<?php

namespace Tests\Feature\Admin;

use App\Enums\DocumentStage;
use App\Enums\DocumentStatus;
use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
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
use App\Models\ScholarshipHistory;
use App\Models\User;
use App\Services\DetalleAdminService;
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

    public function test_cada_tarjeta_lleva_su_numero_seguido_y_el_resumen_el_avatar_del_alumno(): void
    {
        $inscripcion = $this->inscripcion(persona: ['first_name' => 'Lucía', 'last_name' => 'Gómez']);

        $html = $this->ver($inscripcion)->assertOk()->getContent();

        // Avatar con las iniciales del alumno.
        $this->assertStringContainsString('>LG</span>', $html);

        // Las tarjetas se numeran 1, 2, 3... sin saltos, aunque algunas no aparezcan.
        preg_match_all('#rounded-full bg-brand-strong[^>]*>(\d+)</span>#', $html, $numeros);
        $this->assertNotEmpty($numeros[1]);
        $this->assertSame(range(1, count($numeros[1])), array_map('intval', $numeros[1]));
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
            ->assertSee('Familiares inscriptos')
            ->assertSee('Mateo Pérez')
            ->assertSee('Hermano o hermana (comparten: Madre o tutora)')
            ->assertDontSee('Julia Otra');
    }

    public function test_muestra_a_la_madre_o_al_padre_que_tambien_se_inscribieron(): void
    {
        // La madre se inscribió como alumna; su hijo la cargó como madre.
        $madre = Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'Gómez']);
        $inscripcionDeLaMadre = $this->inscripcion(alumno: $madre);
        $hijo = $this->inscripcion(persona: ['first_name' => 'Tomás', 'last_name' => 'Gómez']);
        $this->familiar($hijo, HouseholdRelationship::Madre, $madre);

        // Desde la ficha del hijo se ve a la madre inscripta...
        $this->ver($hijo)->assertOk()
            ->assertSee('Familiares inscriptos')
            ->assertSee('Marta Gómez')
            ->assertSee('Es su madre');

        // ...y desde la de la madre, a su hijo.
        $this->ver($inscripcionDeLaMadre)->assertOk()
            ->assertSee('Familiares inscriptos')
            ->assertSee('Tomás Gómez')
            ->assertSee('Es su hijo o hija');
    }

    public function test_el_padre_que_no_envio_su_inscripcion_no_aparece_como_familiar_inscripto(): void
    {
        $padre = Person::factory()->complete()->create(['first_name' => 'Pablo', 'last_name' => 'Borrador']);
        $this->inscripcion(ScholarshipStatus::Borrador, alumno: $padre);
        $hijo = $this->inscripcion();
        $this->familiar($hijo, HouseholdRelationship::Padre, $padre);

        $this->ver($hijo)->assertOk()->assertDontSee('Familiares inscriptos');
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

        $this->ver($inscripcion)->assertOk()->assertDontSee('Familiares inscriptos')->assertDontSee('Hermano');
    }

    public function test_muestra_en_el_historial_las_otras_convocatorias_del_mismo_alumno(): void
    {
        $alumno = Person::factory()->complete()->create();
        $inscripcion = $this->inscripcion(alumno: $alumno);
        $anterior = $this->inscripcion(
            ScholarshipStatus::Aprobada,
            datos: ['career' => 'Carrera de la convocatoria 2021'],
            alumno: $alumno,
            convocatoria: Call::factory()->create(['year' => 2021]),
        );
        $borrador = $this->inscripcion(
            ScholarshipStatus::Borrador,
            datos: ['career' => 'Carrera del borrador 2022'],
            alumno: $alumno,
            convocatoria: Call::factory()->create(['year' => 2022]),
        );

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Historial de becas')
            ->assertSee('Carrera de la convocatoria 2021')
            ->assertSee('Beca aprobada en:')
            ->assertSee(route('admin.inscripciones.ver', $anterior), false)
            ->assertDontSee($borrador->career);
    }

    public function test_el_historial_trae_las_becas_aprobadas_del_sitio_viejo_buscadas_por_dni(): void
    {
        $alumno = Person::factory()->complete()->create();
        $inscripcion = $this->inscripcion(alumno: $alumno);

        ScholarshipHistory::factory()->create([
            'document_number' => $alumno->document_number,
            'year' => 2023,
            'career' => 'Contador Público',
            'institution' => 'UNICEN',
        ]);
        ScholarshipHistory::factory()->create([
            'document_number' => $alumno->document_number,
            'year' => 2025,
            'type' => ScholarshipType::Transporte,
            'career' => 'Tecnicatura en Turismo',
            'ticket_price' => '$8.000',
        ]);
        ScholarshipHistory::factory()->create(['career' => 'Carrera de otra persona']);

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Historial de becas')
            ->assertSee('Beca aprobada en:')
            ->assertSeeInOrder(['Tecnicatura en Turismo', 'Contador Público'])
            ->assertSee('UNICEN')
            ->assertSee('Boleto: $8.000')
            ->assertSee('Sitio anterior')
            ->assertDontSee('Carrera de otra persona');
    }

    public function test_el_historial_mezcla_el_sitio_viejo_con_este_sitio_de_la_mas_nueva_a_la_mas_vieja(): void
    {
        $alumno = Person::factory()->complete()->create();
        $inscripcion = $this->inscripcion(alumno: $alumno);

        ScholarshipHistory::factory()->create(['document_number' => $alumno->document_number, 'year' => 2024, 'career' => 'Carrera del 2024']);
        $this->inscripcion(
            ScholarshipStatus::Rechazada,
            datos: ['career' => 'Carrera del 2025'],
            alumno: $alumno,
            convocatoria: Call::factory()->create(['year' => 2025]),
        );

        $this->ver($inscripcion)->assertOk()->assertSeeInOrder(['Carrera del 2025', 'Carrera del 2024']);
    }

    public function test_sin_historial_no_aparece_la_seccion(): void
    {
        $this->ver($this->inscripcion())->assertOk()->assertDontSee('Historial de becas');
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

    /** Un documento anual (de la inscripción) del alumno, en el estado indicado. */
    private function subirAnual(Inscription $inscripcion, string $codigo, DocumentStatus $estado = DocumentStatus::Pendiente, bool $anual = true): Document
    {
        $documento = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', $codigo)->id,
            'person_id' => $inscripcion->applicant_person_id,
            'inscription_id' => $anual ? $inscripcion->id : null,
            'stage' => $anual ? DocumentStage::Inscripcion : null,
            'subject' => 'alumno',
        ]);
        $documento->forceFill(['status' => $estado])->save();
        Storage::disk('local')->put($documento->path, '%PDF-1.4 contenido');

        return $documento;
    }

    /**
     * Una inscripción de un alumno que pidió las dos becas, con datos de Estudio (hijo, ingresos, extra) y la madre cargada.
     *
     * @return array{0: Inscription, 1: Person}
     */
    private function conLasDosBecas(): array
    {
        $inscripcion = $this->inscripcion(datos: [
            'career' => 'Enfermería',
            'ticket_price' => 1500,
            'housing' => 'alquila',
            'has_vehicle' => true,
            'occupation' => 'Repositor',
            'declared_income' => 240000,
            'career_year' => 2,
            'establishment_city' => 'Tres Arroyos',
        ]);
        InscriptionScholarship::factory()->withStatus(ScholarshipStatus::EnRevision)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'transport')->id,
        ]);
        $madre = Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'Díaz']);
        $this->familiar($inscripcion, HouseholdRelationship::Madre, $madre, ['occupation' => 'Docente', 'declared_income' => 300000]);
        $this->familiar($inscripcion, HouseholdRelationship::Hijo, Person::factory()->complete()->create(['first_name' => 'Lucas', 'last_name' => 'Pérez']));

        return [$inscripcion, $madre];
    }

    public function test_si_pidio_las_dos_becas_hay_una_ficha_por_beca_con_sus_pestanas(): void
    {
        [$inscripcion] = $this->conLasDosBecas();

        // Sin indicar, abre Estudio. Aparecen las dos pestañas.
        $this->ver($inscripcion)->assertOk()
            ->assertSee('Beca de Estudio')
            ->assertSee('Beca de Transporte')
            ->assertSee(route('admin.inscripciones.ver', [$inscripcion, 'beca' => 'transport']), false);

        // Con una sola beca no hay pestañas.
        $sola = $this->inscripcion();
        $this->ver($sola)->assertOk()->assertDontSee('aria-label="Beca de esta inscripción"', false);
    }

    public function test_la_ficha_de_transporte_no_muestra_lo_que_solo_pide_estudio(): void
    {
        [$inscripcion] = $this->conLasDosBecas();

        $this->ver($inscripcion, null)->assertOk(); // la de Estudio, por defecto
        $transporte = $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', [$inscripcion, 'beca' => 'transport']))->assertOk();

        $transporte
            // Lo de Transporte.
            ->assertSee('Valor del pasaje')
            ->assertSee('Enfermería')
            ->assertSee('Marta Díaz')
            // Lo que es de Estudio, no.
            ->assertDontSee('Hijos del alumno')
            ->assertDontSee('Lucas Pérez')
            ->assertDontSee('Ingresos declarados')
            ->assertDontSee('Total declarado')
            ->assertDontSee('Año que cursa')
            ->assertDontSee('Ciudad donde estudia')
            ->assertDontSee('Vivienda')
            ->assertDontSee('Vehículo')
            ->assertDontSee('Ocupación del alumno')
            ->assertDontSee('Recibo de sueldo');
    }

    public function test_la_ficha_de_transporte_de_un_menor_muestra_solo_al_progenitor_elegido(): void
    {
        [$inscripcion] = $this->conLasDosBecas();
        $inscripcion->applicant->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $padre = $this->familiar($inscripcion, HouseholdRelationship::Padre, Person::factory()->complete()->create(['first_name' => 'Pedro', 'last_name' => 'Rojas']));

        // Estudio cargó a los dos: Estudio los muestra a los dos.
        $this->ver($inscripcion)->assertSee('Marta Díaz')->assertSee('Pedro Rojas');

        // El alumno eligió al padre para Transporte: esa ficha muestra solo a él.
        $inscripcion->scholarships()->whereHas('scholarship', fn ($q) => $q->where('code', 'transport'))->update(['parent_member_id' => $padre->id]);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', [$inscripcion, 'beca' => 'transport']))
            ->assertOk()
            ->assertSee('Pedro Rojas')
            ->assertDontSee('Marta Díaz');
        $this->ver($inscripcion)->assertSee('Marta Díaz')->assertSee('Pedro Rojas');
    }

    public function test_la_ficha_de_estudio_muestra_lo_suyo_y_no_el_valor_del_pasaje(): void
    {
        [$inscripcion] = $this->conLasDosBecas();

        $this->ver($inscripcion)->assertOk()
            ->assertSee('Hijos del alumno (1)')
            ->assertSee('Lucas Pérez')
            ->assertSee('Ingresos declarados')
            ->assertSee('Año que cursa')
            ->assertSee('Vivienda')
            ->assertDontSee('Valor del pasaje');
    }

    public function test_cada_ficha_muestra_solo_la_decision_de_su_beca(): void
    {
        [$inscripcion] = $this->conLasDosBecas();

        $estudio = $this->ver($inscripcion)->assertOk();
        $estudio->assertSee('Decisión · Beca de Estudio', false)->assertDontSee('Decisión · Beca de Transporte', false);

        $transporte = $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', [$inscripcion, 'beca' => 'transport']))->assertOk();
        $transporte->assertSee('Decisión · Beca de Transporte', false)->assertDontSee('Decisión · Beca de Estudio', false);
    }

    public function test_los_documentos_de_estudio_no_aparecen_en_la_ficha_de_transporte(): void
    {
        [$inscripcion, $madre] = $this->conLasDosBecas();
        $dniMadre = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'dni_front')->id,
            'person_id' => $madre->id,
            'inscription_id' => null,
            'subject' => 'madre',
        ]);
        Storage::disk('local')->put($dniMadre->path, '%PDF-1.4 contenido');

        $servicio = app(DetalleAdminService::class);
        $nombres = fn (ScholarshipType $tipo) => collect($servicio->armar($inscripcion, $tipo)['documentos'])->map(fn ($pedido) => $pedido->tipo->code.':'.$pedido->sujeto->value)->all();

        $transporte = $nombres(ScholarshipType::Transporte);
        $estudio = $nombres(ScholarshipType::Estudio);

        // Transporte pide el DNI y la constancia: nada de analítico, plan de estudios, recibos ni documentos de hijos.
        $this->assertContains('dni_front:alumno', $transporte);
        $this->assertContains('enrollment_certificate:alumno', $transporte);
        $this->assertContains('dni_front:madre', $transporte);
        $this->assertNotContains('academic_record:alumno', $transporte);
        $this->assertNotContains('study_plan:alumno', $transporte);
        $this->assertNotContains('income_proof:madre', $transporte);
        $this->assertNotContains('dni_front:hijo', $transporte);

        // Estudio pide todo eso.
        $this->assertContains('academic_record:alumno', $estudio);
        $this->assertContains('income_proof:madre', $estudio);
        $this->assertContains('dni_front:hijo', $estudio);
    }

    public function test_si_la_beca_pedida_no_esta_en_la_inscripcion_abre_la_que_tiene(): void
    {
        $inscripcion = $this->inscripcion(beca: 'transport', datos: ['ticket_price' => 1200]);

        // Pide ver Estudio, que no pidió: abre Transporte, sin error.
        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', [$inscripcion, 'beca' => 'study']))
            ->assertOk()
            ->assertSee('Beca de Transporte')
            ->assertSee('Valor del pasaje');
        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', [$inscripcion, 'beca' => 'cualquiera']))->assertOk();
    }

    public function test_el_dni_de_cada_persona_va_con_sus_datos_y_no_en_la_lista_de_documentos(): void
    {
        $inscripcion = $this->inscripcion(persona: ['document_number' => '30111222']);
        $madre = $this->familiar($inscripcion, HouseholdRelationship::Madre, Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'Díaz']))->person;
        $hijo = $this->familiar($inscripcion, HouseholdRelationship::Hijo, Person::factory()->complete()->create(['first_name' => 'Lucas', 'last_name' => 'Pérez']))->person;

        $dni = app(DetalleAdminService::class)->armar($inscripcion)['dniPorPersona'];

        // Frente y dorso para el alumno, la madre y el hijo.
        $this->assertSame(['DNI (frente)', 'DNI (dorso)'], $dni[$inscripcion->applicant_person_id]->map(fn ($pedido) => $pedido->tipo->name)->all());
        $this->assertCount(2, $dni[$madre->id]);
        $this->assertCount(2, $dni[$hijo->id]);

        // En la pantalla salen dentro de la sección del alumno, de la familia y de cada hijo, antes de la lista de documentos...
        $html = $this->ver($inscripcion)->assertOk()->getContent();
        $this->assertSame(6, substr_count($html, '<figcaption'), 'seis fotos de DNI (alumno, madre, hijo)');
        $this->assertGreaterThan(strpos($html, 'DNI (frente)'), strpos($html, 'id="estudios"'));
        $this->assertLessThan(strpos($html, 'id="documentos"'), strrpos($html, '<figcaption'));

        // ...y la lista de documentos ya no los repite ni arma un grupo por hijo.
        $this->ver($inscripcion)->assertDontSee('Hijo o hija: Lucas Pérez');
    }

    public function test_en_madre_y_padre_las_fotos_del_dni_van_al_final_de_la_tarjeta_despues_de_todos_los_datos(): void
    {
        $inscripcion = $this->inscripcion();
        $this->familiar($inscripcion, HouseholdRelationship::Madre, Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'Díaz']), ['occupation' => 'Docente']);

        $html = $this->ver($inscripcion)->assertOk()->getContent();
        $familia = substr($html, strpos($html, 'id="familia"'), strpos($html, 'id="documentos"') - strpos($html, 'id="familia"'));

        $this->assertLessThan(strpos($familia, '<figcaption'), strpos($familia, 'Docente'));
        $this->assertLessThan(strpos($familia, '<figcaption'), strpos($familia, 'Ocupación'));
    }

    public function test_los_hijos_van_en_una_tarjeta_aparte_y_cada_uno_numerado(): void
    {
        $inscripcion = $this->inscripcion();
        $this->familiar($inscripcion, HouseholdRelationship::Madre);
        $this->familiar($inscripcion, HouseholdRelationship::Hijo, Person::factory()->complete()->create(['first_name' => 'Lucas', 'last_name' => 'Pérez']));
        $this->familiar($inscripcion, HouseholdRelationship::Hijo, Person::factory()->complete()->create(['first_name' => 'Mía', 'last_name' => 'Pérez']));

        $this->ver($inscripcion)->assertOk()
            ->assertSee('id="familia"', false)
            ->assertSee('id="hijos"', false)
            ->assertSeeInOrder(['id="familia"', 'Total declarado', 'id="hijos"', 'Hijos del alumno (2)', 'Hijo 1 de 2', 'Lucas Pérez', 'Hijo 2 de 2', 'Mía Pérez']);
    }

    public function test_la_lista_de_documentos_sale_en_grupos_en_orden_y_con_el_nombre_de_la_madre_y_el_padre(): void
    {
        $inscripcion = $this->inscripcion();
        $this->familiar($inscripcion, HouseholdRelationship::Madre, Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'Díaz']));

        $this->ver($inscripcion)->assertOk()
            ->assertSeeInOrder(['Estudios', 'Madre o tutora', 'Marta Díaz', 'Padre o tutor', 'Información extra']);
    }

    public function test_cada_grupo_cuenta_lo_aprobado_lo_que_falta_revisar_y_lo_que_falta_subir(): void
    {
        $inscripcion = $this->inscripcion();
        $this->subirAnual($inscripcion, 'enrollment_certificate', DocumentStatus::Aprobado);
        $this->subirAnual($inscripcion, 'academic_record');

        $grupo = collect(app(DetalleAdminService::class)->armar($inscripcion)['gruposDeDocumentos'])->firstWhere('titulo', 'Estudios');

        // Estudios pide tres: el plan de estudios (no se subió), la constancia (aprobada) y el analítico (sin revisar).
        $this->assertSame(3, $grupo['total']);
        $this->assertSame(1, $grupo['aprobados']);
        $this->assertSame(1, $grupo['sinRevisar']);
        $this->assertSame(0, $grupo['rechazados']);
        $this->assertSame(1, $grupo['faltan']);

        $this->ver($inscripcion)->assertSee('1 de 3 aprobados')->assertSee('1 sin revisar')->assertSee('Faltan 1');
    }

    public function test_un_grupo_con_todo_aprobado_viene_cerrado_y_uno_con_pendientes_abierto(): void
    {
        $inscripcion = $this->inscripcion();
        $this->subirAnual($inscripcion, 'enrollment_certificate', DocumentStatus::Aprobado);
        $this->subirAnual($inscripcion, 'academic_record', DocumentStatus::Aprobado);
        $this->subirAnual($inscripcion, 'study_plan', DocumentStatus::Aprobado, anual: false);

        $html = $this->ver($inscripcion)->assertOk()->getContent();

        // Estudios (todo aprobado) está cerrado; información extra (con algo por subir) está abierto.
        $this->assertMatchesRegularExpression('/<details class="group[^"]*"\s*>\s*<summary[^>]*>\s*<span>\s*<span class="font-medium text-slate-800">Estudios</', $html);
        $this->assertMatchesRegularExpression('/<details class="group[^"]*"\s+open\s*>\s*<summary[^>]*>\s*<span>\s*<span class="font-medium text-slate-800">Información extra</', $html);
    }

    public function test_una_imagen_se_ve_directo_en_la_ficha_y_un_pdf_dentro_de_un_recuadro(): void
    {
        $inscripcion = $this->inscripcion();
        $frente = $this->subirDni($inscripcion, 'dni_front');
        $frente->forceFill(['mime' => 'image/jpeg'])->save();
        $dorso = $this->subirDni($inscripcion, 'dni_back');
        $dorso->forceFill(['mime' => 'application/pdf'])->save();

        $this->ver($inscripcion)->assertOk()
            // La imagen: miniatura que se agranda al tocarla, sin salir de la página.
            ->assertSee('<img src="'.route('documentos.mostrar', $frente).'"', false)
            ->assertSee('@click="ampliada = ', false)
            // El PDF: dentro de un recuadro.
            ->assertSee('<iframe src="'.route('documentos.mostrar', $dorso).'"', false)
            // Y siempre queda el enlace para abrirlo aparte.
            ->assertSee('Abrir en otra pestaña');
    }

    public function test_los_documentos_de_la_lista_tienen_el_enlace_ver_y_no_miniatura(): void
    {
        $inscripcion = $this->inscripcion();
        $constancia = $this->subirAnual($inscripcion, 'enrollment_certificate');
        $constancia->forceFill(['mime' => 'image/jpeg'])->save();

        $html = $this->ver($inscripcion)->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('documentos.mostrar', $constancia).'" target="_blank"', $html);
        $this->assertStringNotContainsString('<img src="'.route('documentos.mostrar', $constancia).'"', $html);
    }

    public function test_un_documento_sin_subir_no_tiene_vista_previa(): void
    {
        $this->ver($this->inscripcion())->assertOk()
            ->assertDontSee('<iframe', false)
            ->assertDontSee('Abrir en otra pestaña');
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
