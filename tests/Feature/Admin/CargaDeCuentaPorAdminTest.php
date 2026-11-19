<?php

namespace Tests\Feature\Admin;

use App\Enums\AccountStatus;
use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Call;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\PaymentAccount;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Rules\Cbu;
use App\Rules\Cuil;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Un administrador con el permiso `cargar_cuentas` carga la cuenta de cobro en nombre del alumno. Mismas reglas
 * que cuando la carga el alumno; queda "sin verificar" y en el historial figura quién la cargó.
 */
class CargaDeCuentaPorAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $alumno;

    private Inscription $inscripcion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, RoleSeeder::class]);

        $this->alumno = User::factory()->withDni('30111222')->create();
        $this->alumno->assignRole(UserRole::Member);
        $this->alumno->person->update([
            'first_name' => 'Ana',
            'last_name' => 'Gómez',
            'cuil' => Cuil::generate('30111222'),
            'birth_date' => '2000-05-10',
        ]);

        $this->inscripcion = $this->inscripcion(ScholarshipStatus::Aprobada);
    }

    private function inscripcion(ScholarshipStatus $estado): Inscription
    {
        $inscripcion = Inscription::factory()->create([
            'call_id' => Call::factory()->create()->id,
            'applicant_person_id' => $this->alumno->person->id,
            'reference' => 'BEC-2026-000001',
            'submitted_at' => now(),
        ]);

        InscriptionScholarship::factory()->withStatus($estado)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'study')->id,
        ]);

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
        $usuario->givePermissionTo(UserPermission::CargarCuentas->value);

        return $usuario->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(string $titular = 'alumno', array $cambios = []): array
    {
        return [
            'holder' => $titular,
            'cbu' => Cbu::generar(),
            'imagen' => UploadedFile::fake()->image('captura.png', 900, 1800),
            ...$cambios,
        ];
    }

    private function cargar(array $datos, ?User $usuario = null, ?Inscription $inscripcion = null)
    {
        return $this->actingAs($usuario ?? $this->superadmin())
            ->post(route('admin.cuentas.guardar', $inscripcion ?? $this->inscripcion), $datos);
    }

    /* -------------------------------- Permiso --------------------------------- */

    public function test_solo_el_superadmin_trae_el_permiso_por_defecto(): void
    {
        $this->assertFalse($this->admin()->can(UserPermission::CargarCuentas->value));
        $this->assertTrue($this->superadmin()->can(UserPermission::CargarCuentas->value));
    }

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.cuentas.cargar', $this->inscripcion))->assertRedirect(route('login'));
        $this->post(route('admin.cuentas.guardar', $this->inscripcion), $this->datos())->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede_cargarla_por_este_camino(): void
    {
        $this->actingAs($this->alumno)->get(route('admin.cuentas.cargar', $this->inscripcion))->assertForbidden();
        $this->cargar($this->datos(), $this->alumno)->assertForbidden();

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_un_admin_sin_el_permiso_no_puede(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.cuentas.cargar', $this->inscripcion))->assertForbidden();
        $this->cargar($this->datos(), $admin)->assertForbidden();

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_dandole_el_permiso_a_un_admin_puede_cargarla(): void
    {
        $admin = $this->admin();
        $admin->givePermissionTo(UserPermission::CargarCuentas->value);

        $this->actingAs($admin->fresh())->get(route('admin.cuentas.cargar', $this->inscripcion))->assertOk();
        $this->cargar($this->datos(), $admin->fresh())->assertRedirect();

        $this->assertDatabaseCount('payment_accounts', 1);
    }

    public function test_ver_cuentas_no_alcanza_para_cargarla(): void
    {
        $revisor = $this->admin();
        $revisor->givePermissionTo(UserPermission::VerCuentas->value);

        $this->cargar($this->datos(), $revisor->fresh())->assertForbidden();
    }

    public function test_hace_falta_una_beca_aprobada(): void
    {
        $this->inscripcion->scholarships()->update(['status' => ScholarshipStatus::EnRevision]);

        $this->actingAs($this->superadmin())->get(route('admin.cuentas.cargar', $this->inscripcion))->assertForbidden();
        $this->cargar($this->datos())->assertForbidden();

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_un_borrador_no_se_puede(): void
    {
        $this->inscripcion->scholarships()->update(['status' => ScholarshipStatus::Borrador]);

        $this->cargar($this->datos())->assertForbidden();
    }

    /* ------------------------------- La pantalla ------------------------------- */

    public function test_la_pantalla_ofrece_los_titulares(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.cuentas.cargar', $this->inscripcion))
            ->assertOk()
            ->assertSee('en nombre del alumno')
            ->assertDontSee('una sola cuenta')
            ->assertSee('Banco Provincia')
            ->assertSee('Yo, el alumno')
            ->assertSee('data-faltan', false);
    }

    public function test_la_pantalla_avisa_si_ya_tenia_una_cuenta_sin_mostrar_el_cbu(): void
    {
        $cuenta = PaymentAccount::factory()->create(['person_id' => $this->alumno->person->id]);
        $this->inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        $this->actingAs($this->superadmin())->get(route('admin.cuentas.cargar', $this->inscripcion))
            ->assertOk()
            ->assertSee('terminado en', false)
            ->assertSee('la reemplaza')
            ->assertDontSee($cuenta->cbu);
    }

    public function test_el_detalle_ofrece_cargarla_solo_a_quien_tiene_el_permiso(): void
    {
        $url = route('admin.cuentas.cargar', $this->inscripcion);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertDontSee($url, false);

        $this->actingAs($this->adminConPermiso())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertSee('Cargar la cuenta por el alumno')
            ->assertSee($url, false);
    }

    public function test_el_detalle_ofrece_cargar_otra_si_ya_hay_cuenta(): void
    {
        $cuenta = PaymentAccount::factory()->create(['person_id' => $this->alumno->person->id]);
        $this->inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        $this->actingAs($this->adminConPermiso())->get(route('admin.inscripciones.ver', $this->inscripcion))
            ->assertOk()
            ->assertSee('Cambiar la cuenta del alumno');
    }

    /* ------------------------------- Carga ------------------------------- */

    public function test_la_carga_guarda_la_cuenta_cifrada_sin_verificar_y_a_nombre_del_admin(): void
    {
        $admin = $this->superadmin();
        $datos = $this->datos();

        $this->cargar($datos, $admin)
            ->assertRedirect(route('admin.inscripciones.ver', $this->inscripcion).'#cuenta')
            ->assertSessionHas('status');

        $cuenta = $this->inscripcion->refresh()->paymentAccount;

        $this->assertNotNull($cuenta);
        $this->assertSame($datos['cbu'], $cuenta->cbu);
        $this->assertNotSame($datos['cbu'], \DB::table('payment_accounts')->value('cbu'), 'el CBU se guarda cifrado');
        $this->assertSame($this->alumno->person->id, $cuenta->person_id);
        $this->assertSame($admin->id, $cuenta->created_by);
        $this->assertSame(AccountStatus::Pendiente, $cuenta->fresh()->status);

        $imagen = $cuenta->document;
        $this->assertSame('cbu_image', $imagen->documentType->code);
        $this->assertSame($admin->id, $imagen->uploaded_by);
        Storage::disk('local')->assertExists($imagen->path);
    }

    public function test_el_historial_dice_quien_la_cargo_y_que_fue_la_administracion_sin_el_cbu(): void
    {
        $admin = $this->superadmin();
        $datos = $this->datos();

        $this->cargar($datos, $admin);

        $evento = InscriptionEvent::where('type', InscriptionEventType::CuentaCargada)->sole();

        $this->assertSame($admin->id, $evento->actor_id);
        $this->assertFalse($evento->visible_to_applicant);
        $this->assertStringContainsString('Cargada por la administración', (string) $evento->message);
        $this->assertStringNotContainsString($datos['cbu'], (string) $evento->message);
    }

    public function test_el_alumno_ve_la_cuenta_cargada_en_su_panel(): void
    {
        $datos = $this->datos();
        $this->cargar($datos);

        $this->actingAs($this->alumno)->get(route('panel'))
            ->assertOk()
            ->assertSee('Tu cuenta de cobro está cargada')
            ->assertSee(substr($datos['cbu'], -4))
            ->assertDontSee($datos['cbu']);
    }

    public function test_con_la_convocatoria_cerrada_tambien_se_puede(): void
    {
        $this->inscripcion->call->forceFill(['opens_at' => now()->subMonths(6), 'closes_at' => now()->subMonth()])->save();

        $this->cargar($this->datos())->assertRedirect();

        $this->assertDatabaseCount('payment_accounts', 1);
    }

    public function test_cargar_otra_cuenta_reemplaza_a_la_anterior_y_la_conserva(): void
    {
        $this->cargar($this->datos());
        $primera = $this->inscripcion->refresh()->payment_account_id;

        $this->cargar($this->datos());
        $segunda = $this->inscripcion->refresh()->payment_account_id;

        $this->assertNotSame($primera, $segunda);
        $this->assertDatabaseCount('payment_accounts', 2);
        $this->assertNotNull(PaymentAccount::find($primera)->document, 'la anterior conserva su imagen');
    }

    public function test_si_la_anterior_estaba_rechazada_la_nueva_arranca_sin_verificar(): void
    {
        $rechazada = PaymentAccount::factory()->rechazada()->create(['person_id' => $this->alumno->person->id]);
        $this->inscripcion->forceFill(['payment_account_id' => $rechazada->id])->save();

        $this->cargar($this->datos());

        $this->assertSame(AccountStatus::Pendiente, $this->inscripcion->refresh()->paymentAccount->status);
    }

    /* ------------------------------- Titular ------------------------------- */

    public function test_se_carga_la_madre_pidiendo_sus_datos_y_queda_vinculada(): void
    {
        $this->cargar($this->datos('madre', [
            'document_number' => '20123456',
            'cuil' => Cuil::generate('20123456'),
            'first_name' => 'Marta',
            'last_name' => 'López',
            'birth_date' => '1975-06-10',
        ]))->assertRedirect();

        $madre = HouseholdMember::where('inscription_id', $this->inscripcion->id)
            ->where('relationship', HouseholdRelationship::Madre->value)
            ->sole();

        $this->assertSame('20123456', $madre->person->document_number);
        $this->assertSame($madre->person_id, $this->inscripcion->refresh()->paymentAccount->person_id);
    }

    public function test_al_titular_sin_datos_se_los_exige(): void
    {
        $this->cargar($this->datos('madre'))
            ->assertSessionHasErrors(['document_number', 'cuil', 'first_name', 'last_name', 'birth_date']);

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_la_administracion_enlaza_a_una_persona_existente_sin_que_la_fecha_coincida(): void
    {
        // Quien carga por el alumno no conoce a su familia: no se le exige la fecha, pero sí que el CUIL sea el de esa persona.
        $existente = Person::factory()->create([
            'document_number' => '20123456', 'cuil' => Cuil::generate('20123456'), 'birth_date' => '1960-01-01',
            'first_name' => 'Marta', 'last_name' => 'Original',
        ]);

        $this->cargar($this->datos('madre', [
            'document_number' => '20123456', 'cuil' => Cuil::generate('20123456'),
            'first_name' => 'Otra', 'last_name' => 'Distinta', 'birth_date' => '1975-06-10',
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($existente->id, $this->inscripcion->refresh()->paymentAccount->person_id);
        $this->assertSame('1960-01-01', $existente->fresh()->birth_date->format('Y-m-d'), 'no se pisó la fecha que figuraba');

        // Con otro CUIL, no.
        Person::factory()->create(['document_number' => '20999888', 'cuil' => Cuil::generate('20999888')]);
        $this->cargar($this->datos('padre', [
            'document_number' => '20999888', 'cuil' => Cuil::generate('20999888', '27'),
            'first_name' => 'X', 'last_name' => 'Y', 'birth_date' => '1975-06-10',
        ]))->assertSessionHasErrors('document_number');
    }

    public function test_el_dni_del_titular_no_puede_ser_uno_ya_cargado_en_la_inscripcion(): void
    {
        $this->cargar($this->datos('madre', [
            'document_number' => '30111222',
            'cuil' => Cuil::generate('30111222'),
            'first_name' => 'Marta',
            'last_name' => 'López',
        ]))->assertSessionHasErrors(['document_number' => 'Ese DNI ya está cargado en esta inscripción (es el del alumno o el de otro familiar).']);
    }

    public function test_un_menor_con_solo_transporte_no_puede_ser_el_titular(): void
    {
        $this->alumno->person->update(['birth_date' => now()->subYears(16)->toDateString()]);
        $this->inscripcion->scholarships()->update(['scholarship_id' => Scholarship::firstWhere('code', 'transport')->id]);

        $this->cargar($this->datos('alumno'))->assertSessionHasErrors('holder');

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_no_se_ofrece_a_un_progenitor_ausente(): void
    {
        HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcion->id,
            'person_id' => null,
            'relationship' => HouseholdRelationship::Padre,
            'is_absent' => true,
        ]);

        $this->cargar($this->datos('padre'))->assertSessionHasErrors('holder');
    }

    public function test_se_carga_con_un_titular_ya_completo_sin_pedir_datos(): void
    {
        $madre = Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'López']);
        HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcion->id,
            'person_id' => $madre->id,
            'relationship' => HouseholdRelationship::Madre,
        ]);

        $this->cargar($this->datos('madre'))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($madre->id, $this->inscripcion->refresh()->paymentAccount->person_id);
    }

    /* ------------------------------ Validación ------------------------------ */

    public function test_el_cbu_se_valida_igual_que_con_el_alumno(): void
    {
        foreach (['123', Cbu::generar('0110000'), substr(Cbu::generar(), 0, 21).'0'] as $cbu) {
            $this->cargar($this->datos('alumno', ['cbu' => $cbu]))->assertSessionHasErrors('cbu');
        }

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_acepta_el_cbu_con_espacios_o_guiones(): void
    {
        $cbu = Cbu::generar();

        $this->cargar($this->datos('alumno', ['cbu' => substr($cbu, 0, 8).' - '.substr($cbu, 8)]))->assertSessionHasNoErrors();

        $this->assertSame($cbu, $this->inscripcion->refresh()->paymentAccount->cbu);
    }

    public function test_la_imagen_es_obligatoria_y_tiene_que_ser_una_imagen_o_pdf(): void
    {
        $this->cargar(['holder' => 'alumno', 'cbu' => Cbu::generar()])->assertSessionHasErrors('imagen');

        $texto = UploadedFile::fake()->createWithContent('cbu.png', 'esto no es una imagen');
        $this->cargar($this->datos('alumno', ['imagen' => $texto]))->assertSessionHasErrors('imagen');

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_no_se_puede_cargar_en_la_inscripcion_de_otro_con_datos_de_esta(): void
    {
        // La inscripción sale de la URL: con otra inscripción sin beca aprobada no se puede aunque el usuario tenga el permiso.
        $otro = User::factory()->withDni('30999888')->create();
        $otra = Inscription::factory()->create([
            'call_id' => $this->inscripcion->call_id,
            'applicant_person_id' => $otro->person->id,
            'submitted_at' => now(),
        ]);
        InscriptionScholarship::factory()->withStatus(ScholarshipStatus::EnRevision)->create([
            'inscription_id' => $otra->id,
            'scholarship_id' => Scholarship::firstWhere('code', 'study')->id,
        ]);

        $this->cargar($this->datos(), inscripcion: $otra)->assertForbidden();

        $this->assertDatabaseCount('payment_accounts', 0);
    }
}
