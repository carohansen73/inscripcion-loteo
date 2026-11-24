<?php

namespace Tests\Feature\Admin;

use App\Enums\AccountStatus;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\PaymentAccount;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Rules\Cbu;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * La revisión de la cuenta de cobro por la administración: solo quien tiene el permiso `ver_cuentas` ve el CBU
 * completo y la imagen, y la verifica o la rechaza con un motivo. Cada consulta queda en el historial, sin el número.
 */
class RevisionDeCuentasTest extends TestCase
{
    use RefreshDatabase;

    private string $cbu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, RoleSeeder::class]);

        $this->cbu = Cbu::generar('0140123', '9876543210987');
    }

    /**
     * Una inscripción enviada con la beca aprobada y la cuenta ya cargada por el alumno.
     */
    private function inscripcionConCuenta(ScholarshipStatus $estado = ScholarshipStatus::Aprobada, ?User $usuarioAlumno = null): Inscription
    {
        $alumno = $usuarioAlumno?->person
            ?? Person::factory()->complete()->create(['first_name' => 'Ana', 'last_name' => 'Gómez']);

        $inscripcion = Inscription::factory()->create([
            'call_id' => Call::factory()->create()->id,
            'applicant_person_id' => $alumno->id,
            'reference' => 'BEC-2026-000001',
            'submitted_at' => now(),
        ]);

        InscriptionScholarship::factory()->withStatus($estado)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'study')->id,
        ]);

        $imagen = Document::factory()->create([
            'document_type_id' => DocumentType::firstWhere('code', 'cbu_image')->id,
            'person_id' => $alumno->id,
            'inscription_id' => null,
            'subject' => 'alumno',
            'mime' => 'image/jpeg',
            'path' => 'documents/captura-cbu.jpg',
        ]);
        Storage::disk('local')->put($imagen->path, 'imagen del CBU');

        $cuenta = PaymentAccount::factory()->create([
            'person_id' => $alumno->id,
            'cbu' => $this->cbu,
            'document_id' => $imagen->id,
        ]);

        $inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        return $inscripcion;
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function superadmin(): User
    {
        return User::factory()->superadmin()->create();
    }

    /** Un admin al que se le dio el permiso suelto, como se hace hasta que exista la pantalla de permisos. */
    private function adminConPermiso(): User
    {
        $usuario = $this->admin();
        $usuario->givePermissionTo(UserPermission::VerCuentas->value);

        return $usuario->fresh();
    }

    /* -------------------------------- Permiso --------------------------------- */

    public function test_solo_el_superadmin_trae_el_permiso_por_defecto(): void
    {
        $this->assertFalse($this->admin()->can(UserPermission::VerCuentas->value));
        $this->assertTrue($this->superadmin()->can(UserPermission::VerCuentas->value));
    }

    public function test_dandole_el_permiso_a_un_admin_puede_revisar(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.cuentas.ver', $inscripcion))->assertForbidden();

        $admin->givePermissionTo(UserPermission::VerCuentas->value);

        $this->actingAs($admin->fresh())->get(route('admin.cuentas.ver', $inscripcion))->assertOk();
    }

    public function test_sin_sesion_va_al_login(): void
    {
        $inscripcion = $this->inscripcionConCuenta();

        $this->get(route('admin.cuentas.ver', $inscripcion))->assertRedirect(route('login'));
        $this->post(route('admin.cuentas.verificar', [$inscripcion, $inscripcion->payment_account_id]))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede_ver_la_pantalla_ni_revisar(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $alumno = User::factory()->create()->assignRole('member');
        $cuentaId = $inscripcion->payment_account_id;

        $this->actingAs($alumno)->get(route('admin.cuentas.ver', $inscripcion))->assertForbidden();
        $this->actingAs($alumno)->post(route('admin.cuentas.verificar', [$inscripcion, $cuentaId]))->assertForbidden();
        $this->actingAs($alumno)->post(route('admin.cuentas.rechazar', [$inscripcion, $cuentaId]), ['reason' => 'No coincide'])->assertForbidden();

        $this->assertSame(AccountStatus::Pendiente, PaymentAccount::find($cuentaId)->status);
    }

    public function test_un_admin_sin_el_permiso_no_puede_verificar_ni_rechazar(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $admin = $this->admin();
        $cuentaId = $inscripcion->payment_account_id;

        $this->actingAs($admin)->post(route('admin.cuentas.verificar', [$inscripcion, $cuentaId]))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.cuentas.rechazar', [$inscripcion, $cuentaId]), ['reason' => 'No coincide'])->assertForbidden();

        $this->assertSame(AccountStatus::Pendiente, PaymentAccount::find($cuentaId)->status);
    }

    /* ------------------------ Lo que ve cada uno en el detalle ----------------------- */

    public function test_el_detalle_sin_permiso_muestra_solo_los_ultimos_digitos(): void
    {
        $inscripcion = $this->inscripcionConCuenta();

        $respuesta = $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $inscripcion));

        $respuesta->assertOk()
            ->assertSee('Cuenta de cobro')
            ->assertSee('terminado en '.substr($this->cbu, -4))
            ->assertSee('Para ver el CBU completo y la imagen hace falta un permiso especial.')
            ->assertDontSee($this->cbu)
            ->assertDontSee(substr($this->cbu, 0, 8))
            ->assertDontSee('Revisar la cuenta');
    }

    public function test_el_detalle_con_permiso_ofrece_revisar_pero_tampoco_muestra_el_cbu(): void
    {
        $inscripcion = $this->inscripcionConCuenta();

        $respuesta = $this->actingAs($this->adminConPermiso())->get(route('admin.inscripciones.ver', $inscripcion));

        $respuesta->assertOk()
            ->assertSee('Revisar la cuenta')
            ->assertSee(route('admin.cuentas.ver', $inscripcion), false)
            ->assertDontSee($this->cbu);
    }

    public function test_el_detalle_avisa_si_hay_beca_aprobada_y_el_alumno_no_cargo_la_cuenta(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $inscripcion->forceFill(['payment_account_id' => null])->save();

        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $inscripcion))
            ->assertOk()
            ->assertSee('El alumno todavía no cargó su cuenta de cobro.');
    }

    public function test_el_detalle_no_muestra_el_bloque_si_no_hay_beca_aprobada_ni_cuenta(): void
    {
        $inscripcion = $this->inscripcionConCuenta(ScholarshipStatus::EnRevision);
        $inscripcion->forceFill(['payment_account_id' => null])->save();

        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $inscripcion))
            ->assertOk()
            ->assertDontSee('Cuenta de cobro');
    }

    /* ---------------------------- Pantalla de revisión ---------------------------- */

    public function test_la_pantalla_muestra_el_cbu_completo_en_dos_bloques_y_la_imagen(): void
    {
        $inscripcion = $this->inscripcionConCuenta();

        $respuesta = $this->actingAs($this->superadmin())->get(route('admin.cuentas.ver', $inscripcion));

        $respuesta->assertOk()
            ->assertSee(substr($this->cbu, 0, 8).' '.substr($this->cbu, 8))
            ->assertSee('Gómez')
            ->assertSee(route('documentos.mostrar', $inscripcion->paymentAccount->document), false)
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_cada_consulta_queda_en_el_historial_sin_el_cbu(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $revisor = $this->superadmin();

        $this->actingAs($revisor)->get(route('admin.cuentas.ver', $inscripcion))->assertOk();

        $evento = InscriptionEvent::where('type', InscriptionEventType::CuentaConsultada)->sole();

        $this->assertSame($inscripcion->id, $evento->inscription_id);
        $this->assertSame($revisor->id, $evento->actor_id);
        $this->assertFalse($evento->visible_to_applicant);
        $this->assertStringNotContainsString($this->cbu, (string) $evento->message);
        $this->assertStringContainsString('Terminada en '.substr($this->cbu, -4), (string) $evento->message);
    }

    public function test_sin_cuenta_cargada_no_hay_pantalla(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $inscripcion->forceFill(['payment_account_id' => null])->save();

        $this->actingAs($this->superadmin())->get(route('admin.cuentas.ver', $inscripcion))->assertForbidden();
    }

    public function test_un_borrador_no_se_puede_revisar(): void
    {
        $inscripcion = $this->inscripcionConCuenta(ScholarshipStatus::Borrador);

        $this->actingAs($this->superadmin())->get(route('admin.cuentas.ver', $inscripcion))->assertForbidden();
    }

    /* ------------------------------ Verificar y rechazar ------------------------------ */

    public function test_verificar_guarda_quien_y_cuando_y_deja_el_evento(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $revisor = $this->adminConPermiso();
        $cuentaId = $inscripcion->payment_account_id;

        $this->actingAs($revisor)
            ->post(route('admin.cuentas.verificar', [$inscripcion, $cuentaId]))
            ->assertRedirect(route('admin.inscripciones.ver', $inscripcion).'#cuenta')
            ->assertSessionHas('status', 'Cuenta verificada.');

        $cuenta = PaymentAccount::find($cuentaId);
        $this->assertSame(AccountStatus::Verificada, $cuenta->status);
        $this->assertSame($revisor->id, $cuenta->reviewed_by);
        $this->assertNotNull($cuenta->reviewed_at);
        $this->assertNull($cuenta->rejection_reason);

        $evento = InscriptionEvent::where('type', InscriptionEventType::CuentaVerificada)->sole();
        $this->assertSame('pendiente', $evento->from_value);
        $this->assertSame('verificada', $evento->to_value);
        $this->assertStringNotContainsString($this->cbu, (string) $evento->message);
    }

    public function test_rechazar_pide_un_motivo_y_lo_guarda(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $revisor = $this->superadmin();
        $cuentaId = $inscripcion->payment_account_id;

        $this->actingAs($revisor)
            ->post(route('admin.cuentas.rechazar', [$inscripcion, $cuentaId]), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(AccountStatus::Pendiente, PaymentAccount::find($cuentaId)->status);

        $this->actingAs($revisor)
            ->post(route('admin.cuentas.rechazar', [$inscripcion, $cuentaId]), ['reason' => '  El CBU no coincide con la imagen.  '])
            ->assertRedirect(route('admin.inscripciones.ver', $inscripcion).'#cuenta');

        $cuenta = PaymentAccount::find($cuentaId);
        $this->assertSame(AccountStatus::Rechazada, $cuenta->status);
        $this->assertSame('El CBU no coincide con la imagen.', $cuenta->rejection_reason);
        $this->assertSame($revisor->id, $cuenta->reviewed_by);

        $evento = InscriptionEvent::where('type', InscriptionEventType::CuentaRechazada)->sole();
        $this->assertStringContainsString('El CBU no coincide con la imagen.', (string) $evento->message);
        $this->assertStringNotContainsString($this->cbu, (string) $evento->message);
    }

    public function test_la_revision_muestra_el_estado_y_el_motivo_pero_no_quien_reviso(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $revisora = User::factory()->admin()->create(['email' => 'revisora@example.test']);
        $revisora->givePermissionTo(UserPermission::VerCuentas->value);

        $this->actingAs($revisora->fresh())
            ->post(route('admin.cuentas.rechazar', [$inscripcion, $inscripcion->payment_account_id]), ['reason' => 'No coincide']);

        $this->actingAs($this->superadmin())->get(route('admin.cuentas.ver', $inscripcion))
            ->assertOk()
            ->assertSee('Motivo: No coincide')
            ->assertDontSee('revisora@example.test')
            ->assertDontSee('Rechazada por');
    }

    public function test_se_puede_cambiar_de_opinion(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $revisor = $this->superadmin();
        $cuentaId = $inscripcion->payment_account_id;

        $this->actingAs($revisor)->post(route('admin.cuentas.rechazar', [$inscripcion, $cuentaId]), ['reason' => 'No coincide']);
        $this->actingAs($revisor)->post(route('admin.cuentas.verificar', [$inscripcion, $cuentaId]));

        $cuenta = PaymentAccount::find($cuentaId);
        $this->assertSame(AccountStatus::Verificada, $cuenta->status);
        $this->assertNull($cuenta->rejection_reason, 'al verificar se borra el motivo anterior');
    }

    public function test_no_se_revisa_una_cuenta_que_ya_no_es_la_vigente(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $vieja = $inscripcion->payment_account_id;

        $nueva = PaymentAccount::factory()->create(['person_id' => $inscripcion->applicant_person_id]);
        $inscripcion->forceFill(['payment_account_id' => $nueva->id])->save();

        $this->actingAs($this->superadmin())
            ->post(route('admin.cuentas.verificar', [$inscripcion, $vieja]))
            ->assertRedirect(route('admin.inscripciones.ver', $inscripcion).'#cuenta')
            ->assertSessionHasErrors('cuenta');

        $this->assertSame(AccountStatus::Pendiente, PaymentAccount::find($vieja)->status);
    }

    public function test_no_se_revisa_la_cuenta_de_otra_inscripcion(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $ajena = PaymentAccount::factory()->create();

        $this->actingAs($this->superadmin())
            ->post(route('admin.cuentas.verificar', [$inscripcion, $ajena]))
            ->assertSessionHasErrors('cuenta');

        $this->assertSame(AccountStatus::Pendiente, $ajena->fresh()->status);
    }

    /* ------------------------------- Imagen del CBU ------------------------------- */

    public function test_la_imagen_del_cbu_solo_la_abre_quien_tiene_el_permiso(): void
    {
        $inscripcion = $this->inscripcionConCuenta();
        $imagen = $inscripcion->paymentAccount->document;

        $this->actingAs($this->admin())->get(route('documentos.mostrar', $imagen))->assertNotFound();
        $this->actingAs($this->adminConPermiso())->get(route('documentos.mostrar', $imagen))->assertOk();
        $this->actingAs($this->superadmin())->get(route('documentos.mostrar', $imagen))->assertOk();
    }

    public function test_el_cartel_de_la_cuenta_no_es_rojo_si_no_fue_rechazada(): void
    {
        $alumno = User::factory()->create();
        $this->inscripcionConCuenta(ScholarshipStatus::Aprobada, $alumno);

        $this->actingAs($alumno)->get(route('panel'))
            ->assertOk()
            ->assertSee('Tu cuenta de cobro está cargada')
            ->assertDontSee('border-red-500', false);
    }

    public function test_el_alumno_sigue_viendo_su_propia_imagen(): void
    {
        $alumno = User::factory()->create();
        $inscripcion = $this->inscripcionConCuenta(ScholarshipStatus::Aprobada, $alumno);

        $this->actingAs($alumno)->get(route('documentos.mostrar', $inscripcion->paymentAccount->document))->assertOk();
    }

    /* --------------------------- Lo que ve el alumno --------------------------- */

    public function test_si_se_rechaza_el_alumno_ve_el_motivo_en_su_panel_y_vuelve_a_cargarla(): void
    {
        $alumno = User::factory()->create();
        $inscripcion = $this->inscripcionConCuenta(ScholarshipStatus::Aprobada, $alumno);

        $this->actingAs($this->superadmin())
            ->post(route('admin.cuentas.rechazar', [$inscripcion, $inscripcion->payment_account_id]), ['reason' => 'Falta un número del CBU']);

        $this->actingAs($alumno)->get(route('panel'))
            ->assertOk()
            ->assertSee('Tenés que volver a cargar tu cuenta de cobro')
            ->assertSee('Falta un número del CBU')
            ->assertSee('Cargar la cuenta de nuevo')
            // El cartel se pinta de rojo y avisa como alerta para que el alumno note que hay que corregirla.
            ->assertSee('border-red-500', false)
            ->assertSee('role="alert"', false)
            ->assertDontSee($this->cbu);

        $this->actingAs($alumno)->get(route('cuenta'))
            ->assertOk()
            ->assertSee('La administración la rechazó')
            ->assertSee('Falta un número del CBU');
    }

    public function test_el_panel_del_alumno_avisa_solo_si_ya_fue_verificada(): void
    {
        $alumno = User::factory()->create();
        $inscripcion = $this->inscripcionConCuenta(ScholarshipStatus::Aprobada, $alumno);

        $this->actingAs($alumno)->get(route('panel'))
            ->assertSee('CBU terminado en '.substr($this->cbu, -4))
            ->assertDontSee('Ya la revisamos')
            ->assertDontSee('va a revisar');

        $this->actingAs($this->superadmin())
            ->post(route('admin.cuentas.verificar', [$inscripcion, $inscripcion->payment_account_id]));

        $this->actingAs($alumno)->get(route('panel'))->assertSee('Ya la revisamos y está todo bien.');
    }

    public function test_una_cuenta_nueva_arranca_pendiente(): void
    {
        $cuenta = PaymentAccount::factory()->create();

        $this->assertSame(AccountStatus::Pendiente, $cuenta->fresh()->status);
    }
}
