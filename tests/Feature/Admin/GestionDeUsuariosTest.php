<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Exceptions\UserChangeNotAllowedException;
use App\Mail\AltaDeAdministracion;
use App\Models\AuditLog;
use App\Models\Person;
use App\Models\User;
use App\Services\GestionDeUsuariosService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Pantalla de usuarios del superadmin: registrar administradores, cambiar el rol y habilitar o deshabilitar cuentas.
 */
class GestionDeUsuariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function superadmin(): User
    {
        return User::factory()->superadmin()->create();
    }

    private function alumno(string $dni = '40111222', array $atributos = []): User
    {
        $usuario = User::factory()->withDni($dni)->create($atributos);
        $usuario->person->update(['first_name' => 'Ana', 'last_name' => 'Alumna']);
        $usuario->assignRole(UserRole::Member);

        return $usuario;
    }

    /**
     * @return array<string, string>
     */
    private function datosNuevos(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Laura',
            'apellido' => 'Gómez',
            'dni' => '30111222',
            'email' => 'laura@tresarroyos.gov.ar',
            'rol' => 'admin',
        ];
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.usuarios.index'))->assertRedirect(route('login'));
        $this->get(route('admin.usuarios.nuevo'))->assertRedirect(route('login'));
        $this->post(route('admin.usuarios.guardar'))->assertRedirect(route('login'));
    }

    public function test_solo_el_superadmin_trae_el_permiso_por_defecto(): void
    {
        $this->assertTrue($this->superadmin()->can(UserPermission::GestionarUsuarios->value));
        $this->assertFalse(User::factory()->admin()->create()->can(UserPermission::GestionarUsuarios->value));
    }

    public function test_un_admin_y_un_alumno_no_entran_a_ninguna_pantalla_ni_accion(): void
    {
        $objetivo = $this->alumno();

        foreach ([User::factory()->admin()->create(), $this->alumno('40999888')] as $usuario) {
            $this->actingAs($usuario)->get(route('admin.usuarios.index'))->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.usuarios.nuevo'))->assertForbidden();
            $this->actingAs($usuario)->post(route('admin.usuarios.guardar'), $this->datosNuevos())->assertForbidden();
            $this->actingAs($usuario)->patch(route('admin.usuarios.rol', $objetivo), ['rol' => 'superadmin'])->assertForbidden();
            $this->actingAs($usuario)->post(route('admin.usuarios.deshabilitar', $objetivo))->assertForbidden();
            $this->actingAs($usuario)->post(route('admin.usuarios.habilitar', $objetivo))->assertForbidden();
        }

        $this->assertTrue($objetivo->fresh()->hasRole(UserRole::Member->value));
        $this->assertDatabaseMissing('users', ['email' => 'laura@tresarroyos.gov.ar']);
    }

    public function test_el_menu_muestra_el_enlace_solo_al_superadmin(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.dashboard'))->assertSee(route('admin.usuarios.index'), false);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertDontSee(route('admin.usuarios.index'), false);
    }

    /* -------------------------------- Listado -------------------------------- */

    public function test_por_defecto_lista_solo_al_equipo(): void
    {
        $this->alumno('40111222', ['email' => 'alumna@example.test']);
        User::factory()->admin()->create(['email' => 'admin@example.test']);

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee('admin@example.test')
            ->assertDontSee('alumna@example.test');
    }

    public function test_buscando_aparecen_tambien_los_alumnos(): void
    {
        $this->alumno('40111222', ['email' => 'alumna@example.test']);

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['buscar' => 'alumna@example']))
            ->assertOk()
            ->assertSee('alumna@example.test');

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['buscar' => '40111222']))
            ->assertSee('alumna@example.test');

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['buscar' => 'Alumna']))
            ->assertSee('alumna@example.test');
    }

    public function test_filtra_por_rol(): void
    {
        $this->alumno('40111222', ['email' => 'alumna@example.test']);
        User::factory()->admin()->create(['email' => 'admin@example.test']);

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['rol' => 'member']))
            ->assertSee('alumna@example.test')
            ->assertDontSee('admin@example.test');
    }

    public function test_un_filtro_de_rol_invalido_se_rechaza(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['rol' => 'dios']))
            ->assertSessionHasErrors('rol');
    }

    public function test_en_su_propia_fila_no_ofrece_cambiar_nada(): void
    {
        $yo = $this->superadmin();

        $this->actingAs($yo)->get(route('admin.usuarios.index'))
            ->assertSee('No podés cambiar tu propia cuenta.')
            ->assertDontSee(route('admin.usuarios.rol', $yo), false)
            ->assertDontSee(route('admin.usuarios.deshabilitar', $yo), false);
    }

    /* ------------------------------ Registrar admin ------------------------------ */

    public function test_registra_un_administrador_con_su_persona_el_email_verificado_y_solo_ese_rol(): void
    {
        Notification::fake();

        $this->actingAs($this->superadmin())
            ->post(route('admin.usuarios.guardar'), $this->datosNuevos())
            ->assertRedirect(route('admin.usuarios.index', ['buscar' => 'laura@tresarroyos.gov.ar']))
            ->assertSessionHas('status');

        $usuario = User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail();

        $this->assertTrue($usuario->hasRole(UserRole::Admin->value));
        $this->assertFalse($usuario->hasRole(UserRole::Member->value));
        $this->assertNotNull($usuario->email_verified_at);
        $this->assertSame('30111222', $usuario->person->document_number);
        $this->assertSame('Laura', $usuario->person->first_name);
        $this->assertSame('Gómez', $usuario->person->last_name);
    }

    public function test_le_manda_el_mail_de_alta_con_el_enlace_para_elegir_su_clave(): void
    {
        Mail::fake();

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.guardar'), $this->datosNuevos());

        Mail::assertSent(AltaDeAdministracion::class, function (AltaDeAdministracion $mail) {
            $mail->assertTo('laura@tresarroyos.gov.ar');
            $mail->assertSeeInHtml('te registraron como');
            $mail->assertSeeInHtml('administrador');
            $mail->assertSeeInHtml('Elegir mi clave');
            $mail->assertSeeInHtml('60 minutos');
            // El enlace lleva el token y el email, y el mail nunca lleva una clave.
            $mail->assertSeeInHtml(urlencode('laura@tresarroyos.gov.ar'), false);
            $mail->assertSeeInHtml($mail->token, false);
            $mail->assertDontSeeInHtml('contraseña es');

            return true;
        });
    }

    public function test_nadie_conoce_la_clave_inicial_y_con_el_enlace_elige_la_suya(): void
    {
        Mail::fake();

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.guardar'), $this->datosNuevos());

        $usuario = User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail();
        $token = null;
        Mail::assertSent(AltaDeAdministracion::class, function (AltaDeAdministracion $mail) use (&$token) {
            $token = $mail->token;

            return true;
        });

        auth()->logout();
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'laura@tresarroyos.gov.ar',
            'password' => 'MiClaveNueva2026',
            'password_confirmation' => 'MiClaveNueva2026',
        ])->assertSessionHasNoErrors();

        $this->post('/login', ['email' => 'laura@tresarroyos.gov.ar', 'password' => 'MiClaveNueva2026'])->assertRedirect();
        $this->assertAuthenticatedAs($usuario);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_un_superadmin_puede_registrar_a_otro_superadmin_y_trae_todos_los_permisos(): void
    {
        Notification::fake();

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.guardar'), $this->datosNuevos(['rol' => 'superadmin']));

        $usuario = User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail();

        $this->assertTrue($usuario->hasRole(UserRole::Superadmin->value));
        $this->assertTrue($usuario->can(UserPermission::GestionarUsuarios->value));
    }

    public function test_no_se_puede_registrar_con_el_rol_de_alumno_ni_uno_inventado(): void
    {
        Notification::fake();

        foreach (['member', 'dios'] as $rol) {
            $this->actingAs($this->superadmin())
                ->post(route('admin.usuarios.guardar'), $this->datosNuevos(['rol' => $rol]))
                ->assertSessionHasErrors('rol');
        }

        $this->assertDatabaseMissing('users', ['email' => 'laura@tresarroyos.gov.ar']);
    }

    public function test_un_admin_con_el_permiso_suelto_no_puede_registrar_superadmins(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::GestionarUsuarios->value);

        $this->actingAs($admin)->get(route('admin.usuarios.nuevo'))
            ->assertOk()
            ->assertDontSee('value="superadmin"', false);

        $this->actingAs($admin)->post(route('admin.usuarios.guardar'), $this->datosNuevos(['rol' => 'superadmin']))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'laura@tresarroyos.gov.ar']);
    }

    public function test_si_el_email_o_el_dni_ya_tienen_cuenta_manda_a_cambiar_el_rol(): void
    {
        Notification::fake();
        $this->alumno('40111222', ['email' => 'alumna@example.test']);

        $this->actingAs($this->superadmin())
            ->post(route('admin.usuarios.guardar'), $this->datosNuevos(['email' => 'alumna@example.test']))
            ->assertSessionHasErrors('email');

        $this->actingAs($this->superadmin())
            ->post(route('admin.usuarios.guardar'), $this->datosNuevos(['dni' => '40111222']))
            ->assertSessionHasErrors('dni');

        $this->assertSame(1, Person::where('document_number', '40111222')->count());
    }

    public function test_si_el_dni_estaba_cargado_sin_cuenta_se_vincula_y_no_se_duplica(): void
    {
        Notification::fake();
        $persona = Person::create(['document_type' => 'DNI', 'document_number' => '30111222', 'first_name' => 'L.', 'last_name' => 'G.']);

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.guardar'), $this->datosNuevos());

        $this->assertSame(1, Person::where('document_number', '30111222')->count());
        $this->assertSame($persona->id, User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail()->person->id);
    }

    public function test_valida_los_datos(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.usuarios.guardar'), ['email' => 'no-es-un-email', 'dni' => '12', 'rol' => 'admin'])
            ->assertSessionHasErrors(['nombre', 'apellido', 'dni', 'email']);
    }

    public function test_el_dni_con_puntos_y_el_email_con_mayusculas_se_normalizan(): void
    {
        Notification::fake();

        $this->actingAs($this->superadmin())
            ->post(route('admin.usuarios.guardar'), $this->datosNuevos(['dni' => '30.111.222', 'email' => 'Laura@TresArroyos.gov.ar']));

        $usuario = User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail();
        $this->assertSame('30111222', $usuario->person->document_number);
    }

    /* ----------------------------- Reenviar el enlace ----------------------------- */

    private function adminSinEntrar(): User
    {
        return User::factory()->admin()->create(['email' => 'nuevo@tresarroyos.gov.ar', 'last_login_at' => null]);
    }

    public function test_reenvia_el_enlace_a_quien_todavia_no_entro_y_queda_en_la_auditoria(): void
    {
        Mail::fake();
        $super = $this->superadmin();
        $nuevo = $this->adminSinEntrar();

        $this->actingAs($super)->post(route('admin.usuarios.reenviar-enlace', $nuevo))->assertSessionHas('status');

        Mail::assertSent(AltaDeAdministracion::class, fn (AltaDeAdministracion $mail) => $mail->hasTo('nuevo@tresarroyos.gov.ar'));
        $registro = AuditLog::firstOrFail();
        $this->assertSame('enlace_de_clave_reenviado', $registro->event->value);
        $this->assertSame($super->id, $registro->actor_id);
        $this->assertSame($nuevo->id, $registro->subject_id);
        $this->assertNull($registro->data, 'no lleva el token ni nada del mail');
    }

    public function test_el_enlace_reenviado_sirve_para_elegir_la_clave(): void
    {
        Mail::fake();
        $nuevo = $this->adminSinEntrar();

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.reenviar-enlace', $nuevo));

        $token = null;
        Mail::assertSent(AltaDeAdministracion::class, function (AltaDeAdministracion $mail) use (&$token) {
            $token = $mail->token;

            return true;
        });

        auth()->logout();
        $this->post('/reset-password', ['token' => $token, 'email' => $nuevo->email, 'password' => 'MiClaveNueva2026', 'password_confirmation' => 'MiClaveNueva2026'])
            ->assertSessionHasNoErrors();
        $this->post('/login', ['email' => $nuevo->email, 'password' => 'MiClaveNueva2026']);
        $this->assertAuthenticatedAs($nuevo);
    }

    public function test_no_se_puede_reenviar_dos_veces_seguidas_pero_si_pasado_un_minuto(): void
    {
        Mail::fake();
        $super = $this->superadmin();
        $nuevo = $this->adminSinEntrar();

        $this->actingAs($super)->post(route('admin.usuarios.reenviar-enlace', $nuevo))->assertSessionHas('status');
        $this->actingAs($super)->post(route('admin.usuarios.reenviar-enlace', $nuevo))->assertSessionHas('error');
        Mail::assertSentCount(1);

        $this->travel(2)->minutes();

        $this->actingAs($super)->post(route('admin.usuarios.reenviar-enlace', $nuevo))->assertSessionHas('status');
        Mail::assertSentCount(2);
    }

    public function test_solo_se_reenvia_a_quien_es_de_la_administracion_esta_habilitado_y_no_entro(): void
    {
        Mail::fake();
        $super = $this->superadmin();

        $yaEntro = User::factory()->admin()->create(['last_login_at' => now()->subDay()]);
        $deshabilitado = User::factory()->admin()->create(['last_login_at' => null, 'disabled_at' => now()]);
        $alumno = $this->alumno('40999111');

        foreach ([$yaEntro, $deshabilitado, $alumno] as $usuario) {
            $this->actingAs($super)->post(route('admin.usuarios.reenviar-enlace', $usuario))->assertSessionHas('error');
        }

        Mail::assertNothingSent();
        $this->assertSame(0, AuditLog::count());
    }

    public function test_nadie_se_reenvia_el_enlace_a_si_mismo_y_solo_un_superadmin_a_otro_superadmin(): void
    {
        Mail::fake();
        $super = User::factory()->superadmin()->create(['last_login_at' => null]);
        $otroSuper = User::factory()->superadmin()->create(['last_login_at' => null]);

        $this->actingAs($super)->post(route('admin.usuarios.reenviar-enlace', $super))->assertSessionHas('error');

        $conPermiso = User::factory()->admin()->create();
        $conPermiso->givePermissionTo(UserPermission::GestionarUsuarios->value);
        $this->actingAs($conPermiso)->post(route('admin.usuarios.reenviar-enlace', $otroSuper))->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_sin_el_permiso_no_se_puede_reenviar(): void
    {
        $nuevo = $this->adminSinEntrar();

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.usuarios.reenviar-enlace', $nuevo))->assertForbidden();
        $this->actingAs($this->alumno())->post(route('admin.usuarios.reenviar-enlace', $nuevo))->assertForbidden();
    }

    public function test_el_listado_muestra_el_ultimo_ingreso_de_quien_ya_entro(): void
    {
        // Antes `last_login_at` no se convertía a fecha y el listado fallaba (error 500) apenas alguien había entrado.
        $super = $this->superadmin();
        $this->actingAs($super)->get(route('admin.usuarios.index'))->assertOk()->assertSee('Nunca');

        $super->forceFill(['last_login_at' => '2026-11-17 09:30:00'])->save();

        $this->actingAs($super)->get(route('admin.usuarios.index'))->assertOk()->assertSee('17/11/2026 09:30');
    }

    public function test_al_ingresar_se_guarda_el_ultimo_ingreso_y_el_listado_lo_muestra(): void
    {
        $nuevo = $this->adminSinEntrar();
        $nuevo->forceFill(['password' => 'MiClaveNueva2026'])->save();

        $this->post('/login', ['email' => $nuevo->email, 'password' => 'MiClaveNueva2026']);
        $this->assertAuthenticatedAs($nuevo);
        auth()->logout();

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['buscar' => $nuevo->email]))
            ->assertOk()
            ->assertSee(now()->format('d/m/Y'))
            ->assertDontSee(route('admin.usuarios.reenviar-enlace', $nuevo), false);
    }

    public function test_el_boton_aparece_solo_en_quien_todavia_no_entro(): void
    {
        $nuevo = $this->adminSinEntrar();
        $yaEntro = User::factory()->admin()->create(['email' => 'viejo@tresarroyos.gov.ar', 'last_login_at' => now()]);

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee(route('admin.usuarios.reenviar-enlace', $nuevo), false)
            ->assertDontSee(route('admin.usuarios.reenviar-enlace', $yaEntro), false);
    }

    /* ------------------------------- Cambiar el rol ------------------------------- */

    public function test_le_da_el_rol_de_administrador_a_un_alumno_que_ya_tiene_cuenta(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($this->superadmin())
            ->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $alumno->refresh();
        $this->assertTrue($alumno->hasRole(UserRole::Admin->value));
        $this->assertFalse($alumno->hasRole(UserRole::Member->value), 'un solo rol');
    }

    public function test_para_dar_un_rol_de_administracion_a_quien_no_tiene_nombre_hay_que_cargarlo(): void
    {
        $alumno = $this->alumno('40555666');
        $alumno->person->update(['first_name' => null, 'last_name' => null]);

        // Sin nombre ni apellido: no se cambia el rol.
        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin'])->assertSessionHas('error');
        $this->assertTrue($alumno->fresh()->hasRole(UserRole::Member->value));

        // Con uno solo de los dos, tampoco.
        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin', 'nombre' => 'Lucía'])->assertSessionHas('error');
        $this->assertTrue($alumno->fresh()->hasRole(UserRole::Member->value));
        $this->assertNull($alumno->person->fresh()->first_name, 'no se guarda nada si el cambio no se hizo');

        // Con los dos: se guardan en su persona y se cambia el rol.
        $this->actingAs($this->superadmin())
            ->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin', 'nombre' => ' Lucía ', 'apellido' => 'Gómez'])
            ->assertSessionHas('status');

        $this->assertTrue($alumno->fresh()->hasRole(UserRole::Admin->value));
        $this->assertSame('Lucía Gómez', $alumno->person->fresh()->full_name);
    }

    public function test_si_ya_tiene_nombre_no_se_lo_pisa_ni_se_lo_pide(): void
    {
        $alumno = $this->alumno('40555667');

        $this->actingAs($this->superadmin())
            ->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin', 'nombre' => 'Otro', 'apellido' => 'Nombre'])
            ->assertSessionHas('status');

        $this->assertSame('Ana Alumna', $alumno->person->fresh()->full_name);
    }

    public function test_volver_a_alumno_a_quien_no_tiene_nombre_no_lo_pide(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->person->update(['first_name' => null, 'last_name' => null]);

        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $admin), ['rol' => 'member'])->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->hasRole(UserRole::Member->value));
    }

    public function test_el_listado_pide_nombre_y_apellido_solo_a_quien_no_los_tiene(): void
    {
        $sinNombre = $this->alumno('40555668', ['email' => 'sin@example.test']);
        $sinNombre->person->update(['first_name' => null, 'last_name' => null]);
        $this->alumno('40555669', ['email' => 'con@example.test']);

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['buscar' => 'example.test']))
            ->assertOk()
            ->assertSee('id="nombre-'.$sinNombre->id.'"', false)
            ->assertSee('id="apellido-'.$sinNombre->id.'"', false)
            ->assertSee('Esta cuenta no tiene nombre cargado');

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index', ['buscar' => 'con@example.test']))
            ->assertOk()
            ->assertDontSee('Esta cuenta no tiene nombre cargado');
    }

    public function test_el_nuevo_admin_entra_al_panel_pero_no_a_la_gestion_de_usuarios(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin']);

        $this->actingAs($alumno->fresh())->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($alumno->fresh())->get(route('admin.usuarios.index'))->assertForbidden();
    }

    public function test_vuelve_a_alumno_a_un_admin_y_le_saca_tambien_los_permisos_sueltos(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::VerCuentas->value);

        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $admin), ['rol' => 'member'])->assertSessionHas('status');

        $admin = $admin->fresh();
        $this->assertTrue($admin->hasRole(UserRole::Member->value));
        $this->assertFalse($admin->can(UserPermission::VerCuentas->value));
        $this->assertFalse($admin->can(UserPermission::AccederAlPanel->value));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_al_pasar_de_superadmin_a_admin_conserva_los_permisos_sueltos(): void
    {
        $otro = User::factory()->superadmin()->create();
        $yo = $this->superadmin();
        $otro->givePermissionTo(UserPermission::VerCuentas->value);

        $this->actingAs($yo)->patch(route('admin.usuarios.rol', $otro), ['rol' => 'admin'])->assertSessionHas('status');

        $this->assertTrue($otro->fresh()->hasRole(UserRole::Admin->value));
        $this->assertTrue($otro->fresh()->can(UserPermission::VerCuentas->value));
        $this->assertFalse($otro->fresh()->can(UserPermission::GestionarUsuarios->value));
    }

    public function test_un_rol_invalido_se_rechaza(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'dios'])->assertSessionHasErrors('rol');

        $this->assertTrue($alumno->fresh()->hasRole(UserRole::Member->value));
    }

    public function test_nadie_puede_cambiarse_el_rol_a_si_mismo(): void
    {
        $yo = $this->superadmin();
        $otro = $this->superadmin();

        $this->actingAs($yo)->patch(route('admin.usuarios.rol', $yo), ['rol' => 'member'])->assertSessionHas('error');

        $this->assertTrue($yo->fresh()->hasRole(UserRole::Superadmin->value));
        $this->assertTrue($otro->fresh()->hasRole(UserRole::Superadmin->value));
    }

    public function test_un_admin_con_el_permiso_suelto_no_puede_modificar_a_un_superadmin(): void
    {
        $unico = $this->superadmin();
        $quien = User::factory()->admin()->create();
        $quien->givePermissionTo(UserPermission::GestionarUsuarios->value);

        $this->actingAs($quien)->patch(route('admin.usuarios.rol', $unico), ['rol' => 'admin'])->assertSessionHas('error');
        $this->actingAs($quien)->post(route('admin.usuarios.deshabilitar', $unico))->assertSessionHas('error');

        $this->assertTrue($unico->fresh()->hasRole(UserRole::Superadmin->value));
        $this->assertFalse($unico->fresh()->isDisabled());
    }

    /*
     * La regla "nunca queda el sistema sin superadmin habilitado" casi no se puede disparar desde la pantalla (antes
     * saltan "no cambies tu propia cuenta" y "solo un superadmin toca a otro"): es una última defensa del servicio,
     * y se prueba directo. Quien actúa es otro superadmin pero deshabilitado, para que el objetivo sea el único habilitado.
     */
    public function test_el_servicio_no_baja_de_rol_al_unico_superadmin_habilitado(): void
    {
        $unico = $this->superadmin();
        $actor = User::factory()->superadmin()->create(['disabled_at' => now()]);

        try {
            app(GestionDeUsuariosService::class)->cambiarRol($actor, $unico, UserRole::Admin);
            $this->fail('Tendría que haber fallado.');
        } catch (UserChangeNotAllowedException $e) {
            $this->assertStringContainsString('único superadmin habilitado', $e->getMessage());
        }

        $this->assertTrue($unico->fresh()->hasRole(UserRole::Superadmin->value));
    }

    public function test_el_servicio_si_baja_de_rol_a_un_superadmin_cuando_queda_otro_habilitado(): void
    {
        $uno = $this->superadmin();
        $otro = $this->superadmin();

        app(GestionDeUsuariosService::class)->cambiarRol($uno, $otro, UserRole::Admin);

        $this->assertTrue($otro->fresh()->hasRole(UserRole::Admin->value));
        $this->assertTrue($uno->fresh()->hasRole(UserRole::Superadmin->value));
    }

    public function test_un_admin_con_el_permiso_suelto_no_puede_dar_el_rol_de_superadmin(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::GestionarUsuarios->value);
        $alumno = $this->alumno();

        $this->actingAs($admin)->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'superadmin'])->assertSessionHas('error');

        $this->assertFalse($alumno->fresh()->hasRole(UserRole::Superadmin->value));
    }

    public function test_cambiar_al_mismo_rol_no_hace_nada(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $admin), ['rol' => 'admin'])->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->hasRole(UserRole::Admin->value));
    }

    /* ----------------------------- Habilitar / deshabilitar ----------------------------- */

    public function test_deshabilita_y_habilita_una_cuenta(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.deshabilitar', $admin))->assertSessionHas('status');
        $this->assertTrue($admin->fresh()->isDisabled());

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.habilitar', $admin))->assertSessionHas('status');
        $this->assertFalse($admin->fresh()->isDisabled());
    }

    public function test_un_usuario_deshabilitado_deja_de_poder_entrar_al_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin())->post(route('admin.usuarios.deshabilitar', $admin));

        $this->actingAs($admin->fresh())->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_nadie_puede_deshabilitarse_a_si_mismo(): void
    {
        $yo = $this->superadmin();
        $this->superadmin();

        $this->actingAs($yo)->post(route('admin.usuarios.deshabilitar', $yo))->assertSessionHas('error');

        $this->assertFalse($yo->fresh()->isDisabled());
    }

    public function test_el_servicio_no_deshabilita_al_unico_superadmin_habilitado(): void
    {
        $unico = $this->superadmin();
        $actor = User::factory()->superadmin()->create(['disabled_at' => now()]);

        try {
            app(GestionDeUsuariosService::class)->deshabilitar($actor, $unico);
            $this->fail('Tendría que haber fallado.');
        } catch (UserChangeNotAllowedException $e) {
            $this->assertStringContainsString('único superadmin habilitado', $e->getMessage());
        }

        $this->assertFalse($unico->fresh()->isDisabled());
    }

    public function test_un_superadmin_deshabilitado_no_cuenta_como_superadmin_habilitado(): void
    {
        $uno = $this->superadmin();
        $otro = $this->superadmin();
        User::factory()->superadmin()->create(['disabled_at' => now()]);

        app(GestionDeUsuariosService::class)->deshabilitar($uno, $otro);

        $this->assertTrue($otro->fresh()->isDisabled());
    }

    /* ---------------------------------- Registro ---------------------------------- */

    public function test_el_cambio_de_rol_queda_en_la_auditoria_sin_datos_personales(): void
    {
        Notification::fake();
        $alumno = $this->alumno();
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin']);

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::RolCambiado, $registro->event);
        $this->assertSame($superadmin->id, $registro->actor_id);
        $this->assertSame('user', $registro->subject_type);
        $this->assertSame($alumno->id, $registro->subject_id);
        $this->assertEquals(['rol_anterior' => 'member', 'rol_nuevo' => 'admin'], $registro->data);
        $this->assertStringNotContainsString($alumno->email, json_encode($registro->data));
    }
}
