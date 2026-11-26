<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\FamilySlot;
use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Mail\InscripcionEnviada;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Institution;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Rules\Cuil;
use App\Services\DocumentosService;
use App\Services\EnvioService;
use App\Services\FamiliaService;
use App\Services\InscriptionService;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * "Revisar y enviar": qué falta en cada paso y el envío de la inscripción.
 */
class EnvioTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);

        Call::factory()->create();
        $this->usuario = User::factory()->withDni('30111222')->create();
    }

    private function pedirBeca(string $codigo): void
    {
        app(InscriptionService::class)->enroll($this->usuario, Scholarship::firstWhere('code', $codigo));
    }

    private function inscripcion(): Inscription
    {
        return $this->usuario->person->inscriptions()->with(['call', 'applicant', 'scholarships.scholarship'])->firstOrFail();
    }

    private function resumen(): array
    {
        return app(EnvioService::class)->revisar($this->inscripcion());
    }

    private function estados(): array
    {
        return $this->inscripcion()->scholarships()->pluck('status', 'scholarship_id')->map->value->values()->all();
    }

    /* -------- Cargar un paso a mano (sin pasar por la API, que ya tiene sus tests) -------- */

    private function cargarIdentidad(): void
    {
        $this->usuario->person->update([
            'first_name' => 'Ana', 'last_name' => 'Pérez', 'cuil' => Cuil::generate('30111222'),
            'birth_date' => '2000-01-01', 'sex' => 'F', 'marital_status' => 'soltero', 'phone' => '2983123456',
            'street' => 'Mitre', 'street_number' => '100', 'city' => 'Tres Arroyos',
        ]);
    }

    private function cargarEstudios(bool $conAnioYCiudad = true): void
    {
        $this->inscripcion()->update(array_filter([
            'career' => 'Enfermería',
            'institution_id' => Institution::factory()->create()->id,
            'career_year' => $conAnioYCiudad ? '2do' : null,
            'establishment_city' => $conAnioYCiudad ? 'Tres Arroyos' : null,
        ]));
    }

    private function cargarExtra(): void
    {
        $this->inscripcion()->update(['housing' => 'alquila', 'has_vehicle' => false, 'occupation' => 'Repositor', 'declared_income' => 100000]);
    }

    private function cargarFamiliar(HouseholdRelationship $vinculo): void
    {
        HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcion()->id,
            'person_id' => Person::factory()->complete()->create()->id,
            'relationship' => $vinculo,
            'occupation' => 'Empleado',
            'declared_income' => 200000,
        ]);
    }

    /** Sube (con un registro de prueba) todos los documentos obligatorios que falten. */
    private function subirDocumentosObligatorios(): void
    {
        $inscripcion = $this->inscripcion();

        // Los de una persona que todavía no se cargó (madre, padre...) no se pueden subir.
        foreach (app(DocumentosService::class)->faltantes($inscripcion)->filter(fn ($pedido) => $pedido->persona !== null) as $pedido) {
            $esAnual = $pedido->tipo->owner->value === 'inscripcion';

            Document::factory()->create([
                'document_type_id' => $pedido->tipo->id,
                'person_id' => $pedido->persona->id,
                'inscription_id' => $esAnual ? $inscripcion->id : null,
                'stage' => $esAnual ? 'inscripcion' : null,
                'subject' => $pedido->sujeto,
            ]);
        }
    }

    private function completarEstudio(): void
    {
        $this->pedirBeca('study');
        $this->cargarIdentidad();
        $this->cargarEstudios();
        $this->cargarFamiliar(HouseholdRelationship::Madre);
        $this->cargarFamiliar(HouseholdRelationship::Padre);
        $this->cargarExtra();
        $this->subirDocumentosObligatorios();
    }

    /* -------------------------------- Revisión -------------------------------- */

    public function test_una_inscripcion_recien_empezada_no_tiene_ningun_paso_completo(): void
    {
        $this->pedirBeca('study');

        $resumen = $this->resumen();

        $this->assertSame(['identidad', 'estudios', 'madre', 'padre', 'extra'], array_keys($resumen));
        $this->assertSame([], app(EnvioService::class)->pasosCompletos($this->inscripcion()));
        $this->assertFalse(app(EnvioService::class)->estaCompleta($this->inscripcion()));
        $this->assertFalse($resumen['identidad']->datosCompletos);
        $this->assertCount(2, $resumen['identidad']->documentosFaltantes);
    }

    public function test_un_paso_se_completa_con_sus_datos_y_sus_documentos(): void
    {
        $this->pedirBeca('study');
        $this->cargarIdentidad();

        $this->assertTrue($this->resumen()['identidad']->datosCompletos);
        $this->assertFalse($this->resumen()['identidad']->estaCompleto(), 'Faltan los DNI.');

        $this->subirDocumentosObligatorios();

        $this->assertTrue($this->resumen()['identidad']->estaCompleto());
        $this->assertContains('identidad', app(EnvioService::class)->pasosCompletos($this->inscripcion()));
    }

    public function test_estudio_completo_esta_listo_para_enviar(): void
    {
        $this->completarEstudio();

        $this->assertTrue(app(EnvioService::class)->estaCompleta($this->inscripcion()));
        $this->assertEqualsCanonicalizing(
            ['identidad', 'estudios', 'madre', 'padre', 'extra'],
            app(EnvioService::class)->pasosCompletos($this->inscripcion()),
        );
    }

    public function test_si_falta_un_documento_obligatorio_no_esta_completa(): void
    {
        $this->completarEstudio();
        Document::query()->whereHas('documentType', fn ($q) => $q->where('code', 'enrollment_certificate'))->forceDelete();

        $this->assertFalse(app(EnvioService::class)->estaCompleta($this->inscripcion()));
        $this->assertFalse($this->resumen()['estudios']->estaCompleto());
        $this->assertTrue($this->resumen()['estudios']->datosCompletos);
    }

    public function test_un_documento_opcional_no_bloquea_el_envio(): void
    {
        $this->completarEstudio();

        $this->assertFalse(Document::query()->whereHas('documentType', fn ($q) => $q->where('code', 'other'))->exists());
        $this->assertTrue(app(EnvioService::class)->estaCompleta($this->inscripcion()));
    }

    public function test_estudios_exige_anio_y_ciudad_en_estudio(): void
    {
        $this->pedirBeca('study');
        $this->cargarEstudios(conAnioYCiudad: false);

        $this->assertFalse($this->resumen()['estudios']->datosCompletos);
    }

    public function test_estudios_en_transporte_exige_el_valor_del_pasaje(): void
    {
        $this->pedirBeca('transport');
        $this->cargarEstudios(conAnioYCiudad: false);

        $this->assertFalse($this->resumen()['estudios']->datosCompletos);

        $this->inscripcion()->update(['ticket_price' => 1500]);

        $this->assertTrue($this->resumen()['estudios']->datosCompletos);
    }

    public function test_madre_ausente_con_motivo_esta_completa_si_sube_el_comprobante(): void
    {
        $this->completarEstudio();
        HouseholdMember::query()->where('relationship', HouseholdRelationship::Madre)->delete();
        HouseholdMember::factory()->absent()->create(['inscription_id' => $this->inscripcion()->id, 'relationship' => HouseholdRelationship::Madre]);

        $this->assertTrue($this->resumen()['madre']->datosCompletos);
        $this->assertFalse($this->resumen()['madre']->estaCompleto(), 'Falta el comprobante de ausencia.');

        $this->subirDocumentosObligatorios();

        $this->assertTrue($this->resumen()['madre']->estaCompleto());
    }

    public function test_un_familiar_sin_cargar_deja_el_paso_incompleto(): void
    {
        $this->completarEstudio();
        HouseholdMember::query()->where('relationship', HouseholdRelationship::Padre)->delete();

        $this->assertFalse($this->resumen()['padre']->datosCompletos);
        $this->assertFalse(app(EnvioService::class)->estaCompleta($this->inscripcion()));
    }

    public function test_transporte_adulto_solo_revisa_identidad_y_estudios(): void
    {
        $this->usuario->person->update(['birth_date' => '2000-01-01']);
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios'], array_keys($this->resumen()));
    }

    public function test_transporte_menor_con_su_madre_o_padre_cargado_esta_listo(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('transport');
        $this->cargarIdentidad();
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->cargarEstudios(conAnioYCiudad: false);
        $this->inscripcion()->update(['ticket_price' => 1500]);

        $miembro = HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcion()->id,
            'person_id' => Person::factory()->complete()->create()->id,
            'relationship' => HouseholdRelationship::Padre,
        ]);
        $this->subirDocumentosObligatorios();

        $this->assertSame(['identidad', 'estudios', 'progenitor'], array_keys($this->resumen()));
        $this->assertTrue(app(EnvioService::class)->estaCompleta($this->inscripcion()), 'Faltó: '.json_encode(array_keys(array_filter($this->resumen(), fn ($p) => ! $p->estaCompleto()))));
        $this->assertNotNull($miembro->person_id);
    }

    /* --------------------------------- Pantalla -------------------------------- */

    public function test_la_pantalla_exige_sesion_y_una_inscripcion_abierta(): void
    {
        $this->get(route('inscripcion.revisar'))->assertRedirect(route('login'));
        $this->actingAs($this->usuario)->get(route('inscripcion.revisar'))->assertRedirect(route('panel'));
    }

    public function test_la_pantalla_lista_lo_que_falta_y_no_deja_enviar(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->get(route('inscripcion.revisar'))
            ->assertOk()
            ->assertSee('Revisar y enviar')
            ->assertSee('Falta completar')
            ->assertSee('Faltan datos obligatorios.')
            ->assertSee('Falta subir: DNI (frente)')
            ->assertSee('Ir a este paso')
            ->assertSee('El botón se habilita cuando esté todo completo.')
            ->assertSee('disabled', false);
    }

    public function test_la_pantalla_con_todo_completo_habilita_el_envio(): void
    {
        $this->completarEstudio();

        $this->actingAs($this->usuario)->get(route('inscripcion.revisar'))
            ->assertOk()
            ->assertSee('✓ Completo')
            ->assertDontSee('Falta completar')
            ->assertDontSee('El botón se habilita');
    }

    public function test_la_barra_de_progreso_tilda_los_pasos_completos(): void
    {
        $this->pedirBeca('study');
        $this->cargarIdentidad();
        $this->subirDocumentosObligatorios();

        $this->actingAs($this->usuario)->get(route('inscripcion.estudios'))
            ->assertSee('(completo)');
    }

    public function test_cada_paso_de_la_barra_tiene_un_icono_que_existe(): void
    {
        $this->pedirBeca('study');

        // Todos los pasos de Estudio y de Transporte tienen ícono en config/becas.php y el archivo existe.
        foreach (['identidad', 'estudios', 'madre', 'padre', 'progenitor', 'extra', 'revisar'] as $clave) {
            $icono = config('becas.iconos_de_pasos.'.$clave);
            $this->assertNotEmpty($icono, "Falta el ícono del paso {$clave}");
            $this->assertTrue(view()->exists('components.icons.'.$icono), "No existe el ícono {$icono}");
        }

        $this->actingAs($this->usuario)->get(route('inscripcion.identidad'))
            ->assertSee('rounded-full', false)
            ->assertSee('Revisar y enviar');
    }

    /* ---------------------------------- Envío ---------------------------------- */

    public function test_enviar_requiere_sesion(): void
    {
        $this->post(route('inscripcion.enviar'))->assertRedirect(route('login'));
    }

    public function test_incompleta_no_se_envia(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))
            ->assertRedirect(route('inscripcion.revisar'))
            ->assertSessionHas('error');

        $this->assertSame(['borrador'], $this->estados());
        $this->assertNull($this->inscripcion()->submitted_at);
    }

    public function test_completa_se_envia_y_pasa_a_en_revision(): void
    {
        $this->completarEstudio();

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))
            ->assertRedirect(route('panel'))
            ->assertSessionHas('status');

        $inscripcion = $this->inscripcion();
        $this->assertSame(['en_revision'], $this->estados());
        $this->assertNotNull($inscripcion->submitted_at);
        $this->assertSame(sprintf('BEC-%d-%06d', $inscripcion->call->year, $inscripcion->id), $inscripcion->reference);
        $this->assertStringContainsString($inscripcion->reference, session('status'));
    }

    public function test_el_envio_guarda_una_copia_de_lo_enviado(): void
    {
        $this->completarEstudio();

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'));

        $copia = $this->inscripcion()->snapshot;
        $this->assertSame('Ana', $copia['alumno']['first_name']);
        $this->assertSame('Enfermería', $copia['inscripcion']['career']);
        $this->assertSame(['study'], $copia['becas']);
        $this->assertCount(2, $copia['familia']);
        $this->assertNotEmpty($copia['documentos']);
    }

    public function test_al_enviar_se_encola_el_mail_de_confirmacion_al_alumno(): void
    {
        Mail::fake();
        $this->completarEstudio();

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'));

        Mail::assertQueued(InscripcionEnviada::class, fn ($mail) => $mail->hasTo($this->usuario->email)
            && $mail->inscripcion->reference === $this->inscripcion()->reference);
        Mail::assertQueuedCount(1);
    }

    public function test_si_no_se_puede_enviar_no_se_manda_ningun_mail(): void
    {
        Mail::fake();
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'));

        Mail::assertNothingQueued();
    }

    public function test_el_envio_sigue_siendo_valido_aunque_falle_la_cola_del_mail(): void
    {
        $this->completarEstudio();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('cola caída'));

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertRedirect(route('panel'));

        $this->assertSame(['en_revision'], $this->estados());
    }

    public function test_el_envio_queda_en_el_historial(): void
    {
        $this->completarEstudio();

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'));

        $evento = $this->inscripcion()->events()->where('type', InscriptionEventType::CambioDeEstado)->firstOrFail();
        $this->assertSame('borrador', $evento->from_value);
        $this->assertSame('en_revision', $evento->to_value);
        $this->assertSame($this->usuario->id, $evento->actor_id);
        $this->assertTrue($evento->visible_to_applicant);
    }

    public function test_con_las_dos_becas_se_envia_de_a_una_cada_una_con_su_formulario(): void
    {
        $this->pedirBeca('transport');
        $this->completarEstudio();
        $this->inscripcion()->update(['ticket_price' => 1500]);

        // Sin elegir otra, se completa Estudio (primero): se envía solo esa y Transporte sigue en borrador.
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertRedirect(route('panel'));
        $this->assertEqualsCanonicalizing(['en_revision', 'borrador'], $this->estados());

        // Después envía el formulario de Transporte.
        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertRedirect(route('panel'));
        $this->assertSame(['en_revision', 'en_revision'], $this->estados());
    }

    public function test_el_boton_de_cada_tarjeta_elige_el_formulario_de_esa_beca(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)->get(route('inscripcion.comenzar', 'transport'))
            ->assertRedirect(route('inscripcion.identidad'))
            ->assertSessionHas('beca_activa', 'transport');

        $this->actingAs($this->usuario)->get(route('inscripcion.comenzar', 'study'))->assertSessionHas('beca_activa', 'study');

        // Una beca que no pidió, o que ya no se puede completar, no se abre.
        $this->inscripcion()->scholarships()->whereHas('scholarship', fn ($q) => $q->where('code', 'transport'))->update(['status' => ScholarshipStatus::EnRevision]);
        $this->actingAs($this->usuario)->get(route('inscripcion.comenzar', 'transport'))->assertRedirect(route('panel'))->assertSessionHas('error');
        $this->actingAs($this->usuario)->get(route('inscripcion.comenzar', 'otra'))->assertNotFound();
    }

    public function test_con_las_dos_becas_en_borrador_cada_formulario_muestra_solo_lo_suyo(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        // Estudio: hijos, datos extra y madre y padre.
        $this->withSession(['beca_activa' => 'study'])->actingAs($this->usuario)->get(route('inscripcion.identidad'))->assertOk()->assertSee('Tus hijos');
        $this->withSession(['beca_activa' => 'study'])->actingAs($this->usuario)->get(route('inscripcion.extra'))->assertOk();
        $this->withSession(['beca_activa' => 'study'])->actingAs($this->usuario)->get(route('inscripcion.madre'))->assertOk();

        // Transporte: nada de eso.
        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->get(route('inscripcion.identidad'))->assertOk()->assertDontSee('Tus hijos');
        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->get(route('inscripcion.extra'))->assertRedirect(route('panel'));
        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->get(route('inscripcion.madre'))->assertRedirect(route('panel'));
        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->getJson('/api/inscription/children')->assertForbidden();
    }

    public function test_una_beca_retirada_no_se_envia(): void
    {
        $this->pedirBeca('transport');
        $this->completarEstudio();
        $this->inscripcion()->update(['ticket_price' => 1500]);
        $transporte = $this->inscripcion()->scholarships->first(fn ($p) => $p->scholarship->code === 'transport');
        app(InscriptionService::class)->withdraw($this->usuario, $transporte);

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertRedirect(route('panel'));

        $this->assertEqualsCanonicalizing(['en_revision', 'retirada'], $this->estados());
    }

    public function test_despues_de_enviar_ya_no_se_puede_editar_ni_enviar_de_nuevo(): void
    {
        $this->completarEstudio();
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'));

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))
            ->assertRedirect(route('panel'))
            ->assertSessionHas('error');
        $this->actingAs($this->usuario)->get(route('inscripcion.identidad'))->assertRedirect(route('panel'));
        $this->actingAs($this->usuario)->get(route('inscripcion.revisar'))->assertRedirect(route('panel'));
        $this->actingAs($this->usuario)->putJson('/api/inscription/studies', ['career' => 'Otra'])->assertForbidden();
        $this->actingAs($this->usuario)->getJson('/api/inscription/documents')->assertForbidden();

        $this->assertSame('Enfermería', $this->inscripcion()->career);
    }

    public function test_el_envio_no_toca_las_becas_que_ya_tienen_decision(): void
    {
        $this->completarEstudio();
        $this->pedirBeca('transport');
        $this->inscripcion()->update(['ticket_price' => 1500]);
        $this->inscripcion()->scholarships()
            ->whereHas('scholarship', fn ($q) => $q->where('code', 'study'))
            ->update(['status' => ScholarshipStatus::Aprobada]);

        // Con una beca aprobada, la otra (borrador) se puede seguir completando y enviando.
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertRedirect(route('panel'));

        $this->assertEqualsCanonicalizing(['aprobada', 'en_revision'], $this->estados());
    }

    public function test_al_reenviar_despues_de_pedir_correcciones_la_beca_queda_marcada_como_corregida(): void
    {
        $this->completarEstudio();
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'));

        // La primera vez no es una corrección.
        $this->assertNull($this->inscripcion()->scholarships()->sole()->corrected_at);

        // La administración pide correcciones y el alumno reenvía.
        $this->inscripcion()->scholarships()->update(['status' => ScholarshipStatus::Incompleta, 'decision_reason' => 'Falta algo']);
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertRedirect(route('panel'));

        $beca = $this->inscripcion()->scholarships()->sole();
        $this->assertSame(ScholarshipStatus::EnRevision, $beca->status);
        $this->assertNotNull($beca->corrected_at);
    }

    public function test_con_un_documento_rechazado_sin_reemplazar_no_se_puede_enviar(): void
    {
        $this->completarEstudio();
        $this->assertTrue(app(EnvioService::class)->estaCompleta($this->inscripcion()));

        $documento = Document::where('subject', 'alumno')->firstOrFail();
        $documento->forceFill(['status' => DocumentStatus::Rechazado, 'rejection_reason' => 'Está borroso'])->save();

        $this->assertFalse(app(EnvioService::class)->estaCompleta($this->inscripcion()));

        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(['borrador'], $this->estados());

        // La pantalla de revisión dice qué hay que hacer con ese documento.
        $this->actingAs($this->usuario)->get(route('inscripcion.revisar'))
            ->assertSee('Reemplazar el documento rechazado: '.$documento->documentType->name);

        // Cuando lo reemplaza (el nuevo vuelve a quedar sin revisar), ya se puede enviar.
        $documento->forceFill(['status' => DocumentStatus::Pendiente, 'rejection_reason' => null])->save();
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertSessionMissing('error');
        $this->assertSame(['en_revision'], $this->estados());
    }

    public function test_un_documento_opcional_rechazado_tambien_hay_que_cambiarlo_o_sacarlo(): void
    {
        $this->completarEstudio();
        $otro = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'other')->id,
            'person_id' => $this->usuario->person->id,
            'inscription_id' => $this->inscripcion()->id,
            'stage' => 'inscripcion',
            'subject' => 'alumno',
        ]);
        $otro->forceFill(['status' => DocumentStatus::Rechazado, 'rejection_reason' => 'No es lo que se pide'])->save();

        $this->assertFalse(app(EnvioService::class)->estaCompleta($this->inscripcion()));
    }

    public function test_con_estudio_ya_enviada_al_pedir_transporte_solo_falta_el_valor_del_pasaje(): void
    {
        $this->completarEstudio();
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertSessionMissing('error');

        // Estudio ya está enviada (y aprobada); ahora pide Transporte.
        $this->inscripcion()->scholarships()->update(['status' => ScholarshipStatus::Aprobada]);
        $this->pedirBeca('transport');

        // Los datos y los documentos ya estaban: lo único que se suma es el valor del pasaje (en el paso Estudios).
        $faltan = collect($this->resumen())->filter(fn ($paso) => ! $paso->estaCompleto());
        $this->assertSame(['estudios'], $faltan->keys()->all());
        $this->assertTrue($faltan['estudios']->documentosFaltantes->isEmpty());
        $this->assertFalse(app(EnvioService::class)->estaCompleta($this->inscripcion()));

        $this->inscripcion()->update(['ticket_price' => 1500]);

        $this->assertTrue(app(EnvioService::class)->estaCompleta($this->inscripcion()));
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertSessionMissing('error');

        // Transporte pasa a revisión y Estudio no se toca.
        $estados = $this->inscripcion()->scholarships()->with('scholarship')->get()->mapWithKeys(fn ($beca) => [$beca->scholarship->code => $beca->status]);
        $this->assertSame(ScholarshipStatus::Aprobada, $estados['study']);
        $this->assertSame(ScholarshipStatus::EnRevision, $estados['transport']);
    }

    /** El alumno envía Estudio (queda aprobada) y recién después empieza Transporte. */
    private function estudioEnviadaYTransporteEnBorrador(): void
    {
        $this->completarEstudio();
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertSessionMissing('error');
        $this->inscripcion()->scholarships()->update(['status' => ScholarshipStatus::Aprobada]);
        $this->pedirBeca('transport');
    }

    public function test_con_estudio_enviada_el_formulario_de_transporte_no_muestra_ni_deja_cambiar_lo_de_estudio(): void
    {
        $this->estudioEnviadaYTransporteEnBorrador();

        // Rigen las reglas de Transporte: solo los pasos de Transporte.
        $this->assertSame(ScholarshipType::Transporte, app(InscriptionService::class)->tipoQueRige($this->inscripcion()));
        $this->assertSame(['identidad', 'estudios'], array_keys($this->resumen()));

        // Lo que es solo de Estudio está cerrado: datos extra, madre y padre, hijos.
        $this->actingAs($this->usuario)->get(route('inscripcion.extra'))->assertRedirect(route('panel'));
        $this->actingAs($this->usuario)->get(route('inscripcion.madre'))->assertRedirect(route('panel'));
        $this->actingAs($this->usuario)->get(route('inscripcion.padre'))->assertRedirect(route('panel'));
        $this->actingAs($this->usuario)->getJson('/api/inscription/children')->assertForbidden();
        $this->actingAs($this->usuario)->putJson('/api/inscription/children', ['hijos' => []])->assertForbidden();
        $this->actingAs($this->usuario)->putJson('/api/inscription/extra', ['housing' => 'propia', 'has_vehicle' => true, 'occupation' => 'Otra', 'declared_income' => 1])->assertForbidden();
        $this->actingAs($this->usuario)->get(route('inscripcion.identidad'))->assertOk()->assertDontSee('Tus hijos');

        // El paso Estudios pide el valor del pasaje y no el año ni la ciudad.
        $this->actingAs($this->usuario)->get(route('inscripcion.estudios'))->assertOk();
    }

    public function test_transporte_no_cambia_el_año_ni_la_ciudad_que_cargo_estudio(): void
    {
        $this->estudioEnviadaYTransporteEnBorrador();

        $this->actingAs($this->usuario)->putJson('/api/inscription/studies', [
            'career' => 'Enfermería',
            'institution_id' => $this->inscripcion()->institution_id,
            'ticket_price' => 1800,
            'career_year' => '5to',
            'establishment_city' => 'Otra ciudad',
        ])->assertOk();

        $inscripcion = $this->inscripcion();
        $this->assertSame('2do', $inscripcion->career_year);
        $this->assertSame('Tres Arroyos', $inscripcion->establishment_city);
        $this->assertSame('1800.00', (string) $inscripcion->ticket_price);
    }

    public function test_los_documentos_de_estudio_no_se_piden_ni_se_pueden_subir_al_completar_transporte(): void
    {
        $this->estudioEnviadaYTransporteEnBorrador();

        $pedidos = fn (string $paso) => collect($this->actingAs($this->usuario)->getJson('/api/inscription/documents?step='.$paso)->assertOk()->json('data'))->pluck('name')->all();

        // Estudios (Estudio) pide analítico y plan de estudios; Transporte solo la constancia (y "otros", opcional).
        $this->assertNotContains('Analítico del secundario o historia académica', $pedidos('estudios'));
        $this->assertNotContains('Plan de estudios', $pedidos('estudios'));
        $this->assertContains('Constancia de inscripción o de alumno regular', $pedidos('estudios'));
        $this->assertSame([], $pedidos('extra'));

        // Y lo que no se pide no se puede subir.
        $claveDelAnalitico = DocumentType::firstWhere('code', 'academic_record')->id.':alumno:'.$this->usuario->person->id;
        $this->actingAs($this->usuario)->postJson('/api/inscription/documents', [
            'key' => $claveDelAnalitico,
            'archivo' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n".str_repeat('a', 1024)."\n%%EOF"),
        ])->assertUnprocessable();
    }

    public function test_si_estudio_esta_incompleta_rige_estudio_aunque_transporte_ya_este_enviada(): void
    {
        $this->completarEstudio();
        $this->pedirBeca('transport');
        $this->inscripcion()->update(['ticket_price' => 1500]);
        $this->actingAs($this->usuario)->post(route('inscripcion.enviar'))->assertSessionMissing('error');

        // La administración le pide correcciones solo de Estudio.
        $this->inscripcion()->scholarships()->whereHas('scholarship', fn ($q) => $q->where('code', 'study'))->update(['status' => ScholarshipStatus::Incompleta]);

        $this->assertSame(ScholarshipType::Estudio, app(InscriptionService::class)->tipoQueRige($this->inscripcion()));
        $this->assertFalse(app(InscriptionService::class)->pideValorDelPasaje($this->inscripcion()), 'el pasaje es de Transporte, que ya se envió');
        $this->actingAs($this->usuario)->get(route('inscripcion.extra'))->assertOk();
    }

    public function test_completar_transporte_conserva_la_ocupacion_y_los_ingresos_de_un_familiar_cargado_en_estudio(): void
    {
        $this->completarEstudio();
        $madre = $this->inscripcion()->householdMembers()->where('relationship', HouseholdRelationship::Madre)->firstOrFail();
        $datos = $madre->person->only(['document_number', 'cuil', 'first_name', 'last_name', 'birth_date', 'sex', 'street', 'street_number', 'city']);

        // Se guarda a la madre con lo que pide Transporte: sin ocupación ni ingresos.
        app(FamiliaService::class)->guardar($this->inscripcion(), FamilySlot::Madre, $datos + ['is_absent' => false]);

        $madre->refresh();
        $this->assertSame('Empleado', $madre->occupation);
        $this->assertSame('200000.00', (string) $madre->declared_income);
    }
}
