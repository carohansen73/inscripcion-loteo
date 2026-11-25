<?php

namespace Tests\Feature\Admin;

use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Call;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use App\Services\ResumenAdminService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Acceso al panel de administración (por permiso, no por rol) y su pantalla de inicio.
 */
class PanelDeAdministracionTest extends TestCase
{
    use RefreshDatabase;

    /* ------------------------------- Acceso -------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_entra(): void
    {
        $this->seed(RoleSeeder::class);
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($alumno)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_y_superadmin_entran(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
        $this->actingAs(User::factory()->superadmin()->create())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_el_acceso_depende_del_permiso_y_no_del_rol(): void
    {
        $this->seed(RoleSeeder::class);

        // Un alumno al que se le da el permiso suelto entra, sin cambiarle el rol.
        $alumno = User::factory()->create()->assignRole(UserRole::Member);
        $alumno->givePermissionTo(UserPermission::AccederAlPanel->value);
        $this->actingAs($alumno)->get(route('admin.dashboard'))->assertOk();

        // Un admin al que se le quita el permiso al rol deja de entrar.
        $admin = User::factory()->admin()->create();
        Role::findByName(UserRole::Admin->value)->revokePermissionTo(UserPermission::AccederAlPanel->value);
        $admin->forgetCachedPermissions();
        $this->actingAs($admin->fresh())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_un_usuario_deshabilitado_no_entra(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->disable();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_el_seeder_da_los_permisos_a_cada_rol_y_no_quita_los_que_se_agregaron(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertSame([], Role::findByName(UserRole::Member->value)->permissions->all());
        $this->assertTrue(Role::findByName(UserRole::Admin->value)->hasPermissionTo(UserPermission::AccederAlPanel->value));
        $this->assertTrue(Role::findByName(UserRole::Superadmin->value)->hasPermissionTo(UserPermission::AccederAlPanel->value));

        // Un permiso que se le dio a mano al member sobrevive a volver a correr el seeder.
        Role::findByName(UserRole::Member->value)->givePermissionTo(UserPermission::AccederAlPanel->value);
        $this->seed(RoleSeeder::class);
        $this->assertTrue(Role::findByName(UserRole::Member->value)->hasPermissionTo(UserPermission::AccederAlPanel->value));
    }

    /* --------------------------------- Marco --------------------------------- */

    public function test_el_marco_muestra_el_menu_el_usuario_y_no_se_indexa(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertSee('Menú de administración', false)
            ->assertSee('Inicio')
            ->assertSee('Mi perfil')
            ->assertDontSee('Volver al sitio')
            ->assertSee('Cerrar sesión')
            ->assertSee($admin->display_name)
            ->assertSee('noindex', false);
    }

    public function test_el_menu_solo_muestra_lo_que_el_usuario_puede_ver(): void
    {
        $this->seed(RoleSeeder::class);
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);

        $this->actingAs($usuario)->get(route('admin.dashboard'))
            ->assertSee('Menú de administración', false)
            ->assertSee(route('admin.dashboard'), false);
    }

    public function test_el_sitio_del_alumno_no_muestra_el_enlace_a_administracion(): void
    {
        $this->actingAs(User::factory()->create())->get(route('panel'))->assertOk()->assertDontSee('Administración');
    }

    public function test_quien_administra_no_usa_mi_panel_y_va_directo_al_panel_de_administracion(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->superadmin()->create()] as $usuario) {
            $this->actingAs($usuario)->get(route('panel'))->assertRedirect(route('admin.dashboard'));
            $this->actingAs($usuario)->get(route('home'))->assertRedirect(route('admin.dashboard'));
        }
    }

    public function test_quien_administra_llega_a_su_perfil_desde_el_menu_y_ahi_no_ve_mi_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee(route('profile.edit'), false);

        $this->actingAs($admin)->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Mi panel')
            ->assertSee('Administración');
    }

    /* ------------------------------ Pantalla de inicio ----------------------------- */

    public function test_el_inicio_cuenta_las_becas_enviadas_por_estado_sin_borradores_ni_retiradas(): void
    {
        $this->seed(ScholarshipSeeder::class);
        Call::factory()->create();
        $estudio = Scholarship::firstWhere('code', 'study');

        $estados = [
            ScholarshipStatus::EnRevision, ScholarshipStatus::EnRevision, ScholarshipStatus::Aprobada,
            ScholarshipStatus::Borrador, ScholarshipStatus::Retirada,
        ];

        foreach ($estados as $i => $estado) {
            $usuario = User::factory()->withDni((string) (30000000 + $i))->create();
            $beca = app(InscriptionService::class)->enroll($usuario, $estudio);
            $beca->forceFill(['status' => $estado])->save();
        }

        $respuesta = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

        $respuesta->assertOk()->assertSee('Se cuentan solo las inscripciones ya enviadas');

        $resumen = app(ResumenAdminService::class)->inicio();
        $estudioResumen = collect($resumen['becas'])->firstWhere('nombre', $estudio->name);

        $this->assertSame(3, $estudioResumen['total']);
        $this->assertSame(
            ['En revisión' => 2, 'Incompleta' => 0, 'Aprobada' => 1, 'Rechazada' => 0],
            collect($estudioResumen['estados'])->pluck('cantidad', 'etiqueta')->all(),
        );
    }

    public function test_el_inicio_sin_convocatoria_avisa_en_lugar_de_fallar(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Todavía no hay una convocatoria cargada');
    }

    public function test_un_aviso_de_que_salio_bien_se_muestra_en_una_ventana(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['status' => 'Quedó guardado.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('role="alertdialog"', false)
            ->assertSee('Listo')
            ->assertSee('Quedó guardado.')
            ->assertDontSee('No se pudo completar');
    }

    public function test_un_aviso_de_que_salio_mal_se_muestra_en_una_ventana(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['error' => 'No se pudo guardar.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('role="alertdialog"', false)
            ->assertSee('No se pudo completar')
            ->assertSee('No se pudo guardar.');
    }

    public function test_sin_avisos_no_aparece_la_ventana(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('role="alertdialog"', false);
    }
}
