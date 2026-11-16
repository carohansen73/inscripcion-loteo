<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\GestionDeUsuariosService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Permisos sueltos: el superadmin le da a un administrador permisos extra (por ejemplo, ver el CBU) además de los de su
 * rol, o se los saca. Van por usuario, no por rol.
 */
class PermisosDeUsuariosTest extends TestCase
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

    /**
     * @param  list<string>  $permisos
     */
    private function guardar(User $actor, User $objetivo, array $permisos)
    {
        return $this->actingAs($actor)->put(route('admin.usuarios.permisos.guardar', $objetivo), ['permisos' => $permisos]);
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.usuarios.permisos', $admin))->assertRedirect(route('login'));
        $this->put(route('admin.usuarios.permisos.guardar', $admin))->assertRedirect(route('login'));
    }

    public function test_un_admin_y_un_alumno_no_entran_ni_guardan(): void
    {
        $objetivo = User::factory()->admin()->create();
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        foreach ([User::factory()->admin()->create(), $alumno] as $usuario) {
            $this->actingAs($usuario)->get(route('admin.usuarios.permisos', $objetivo))->assertForbidden();
            $this->guardar($usuario, $objetivo, [UserPermission::VerCuentas->value])->assertForbidden();
        }

        $this->assertFalse($objetivo->fresh()->can(UserPermission::VerCuentas->value));
    }

    /* -------------------------------- Pantalla -------------------------------- */

    public function test_la_pantalla_muestra_lo_del_rol_y_los_extra_marcando_los_de_cobro(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::VerCuentas->value);

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.permisos', $admin))
            ->assertOk()
            ->assertSee('Los que trae su rol')
            ->assertSee('Decidir las becas')
            ->assertSee('Ver y revisar las cuentas de cobro')
            ->assertSee('Datos de cobro')
            ->assertSee('value="ver_cuentas"', false)
            ->assertDontSee('value="ver_inscripciones"', false, 'lo que trae el rol no se ofrece como extra')
            ->assertDontSee('value="gestionar_usuarios"', false)
            ->assertDontSee('value="acceder_al_panel"', false);
    }

    public function test_el_extra_que_ya_tiene_aparece_tildado(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::VerCuentas->value);

        $html = $this->actingAs($this->superadmin())->get(route('admin.usuarios.permisos', $admin))->getContent();

        $this->assertMatchesRegularExpression('/id="permiso-ver_cuentas"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="permiso-exportar_cuentas"[^>]*checked/', $html);
    }

    public function test_un_superadmin_o_un_alumno_no_tienen_permisos_sueltos_para_dar(): void
    {
        $otroSuperadmin = $this->superadmin();
        $alumno = User::factory()->create()->assignRole(UserRole::Member);
        $yo = $this->superadmin();

        $this->actingAs($yo)->get(route('admin.usuarios.permisos', $otroSuperadmin))
            ->assertOk()
            ->assertSee('ya tiene todos los permisos')
            ->assertDontSee('name="permisos[]"', false);

        $this->actingAs($yo)->get(route('admin.usuarios.permisos', $alumno))
            ->assertOk()
            ->assertSee('solo a administradores')
            ->assertDontSee('name="permisos[]"', false);
    }

    public function test_nadie_edita_sus_propios_permisos(): void
    {
        $yo = $this->superadmin();

        $this->actingAs($yo)->get(route('admin.usuarios.permisos', $yo))
            ->assertRedirect(route('admin.usuarios.index'))
            ->assertSessionHas('error');

        $this->guardar($yo, $yo, [UserPermission::VerCuentas->value])->assertSessionHas('error');
    }

    /* ------------------------------- Dar y quitar ------------------------------- */

    public function test_le_da_permisos_extra_y_el_admin_puede_usarlos(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.exportar-cuentas'))->assertForbidden();

        $this->guardar($this->superadmin(), $admin, [UserPermission::ExportarCuentas->value])
            ->assertRedirect(route('admin.usuarios.permisos', $admin))
            ->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->can(UserPermission::ExportarCuentas->value));
        $this->actingAs($admin->fresh())->get(route('admin.exportar-cuentas'))->assertOk();
        // Los demás siguen sin darse.
        $this->assertFalse($admin->fresh()->can(UserPermission::VerCuentas->value));
    }

    public function test_al_destildar_se_le_saca(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo([UserPermission::VerCuentas->value, UserPermission::ExportarCuentas->value]);

        $this->guardar($this->superadmin(), $admin, [UserPermission::VerCuentas->value])->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->can(UserPermission::VerCuentas->value));
        $this->assertFalse($admin->fresh()->can(UserPermission::ExportarCuentas->value));
        $this->actingAs($admin->fresh())->get(route('admin.exportar-cuentas'))->assertForbidden();
    }

    public function test_sin_tildar_nada_se_sacan_todos_los_extra(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::VerCuentas->value);

        $this->actingAs($this->superadmin())->put(route('admin.usuarios.permisos.guardar', $admin))->assertSessionHas('status');

        $this->assertFalse($admin->fresh()->can(UserPermission::VerCuentas->value));
    }

    public function test_sacar_los_extra_no_toca_lo_que_trae_el_rol(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::VerCuentas->value);

        $this->actingAs($this->superadmin())->put(route('admin.usuarios.permisos.guardar', $admin));

        $admin = $admin->fresh();
        $this->assertTrue($admin->can(UserPermission::AccederAlPanel->value));
        $this->assertTrue($admin->can(UserPermission::DecidirBecas->value));
    }

    public function test_un_permiso_que_ya_trae_el_rol_no_se_guarda_como_suelto(): void
    {
        $admin = User::factory()->admin()->create();

        $this->guardar($this->superadmin(), $admin, [UserPermission::VerInscripciones->value, UserPermission::VerCuentas->value])
            ->assertSessionHas('status');

        $this->assertSame(['ver_cuentas'], $admin->fresh()->getDirectPermissions()->pluck('name')->all());
    }

    public function test_no_se_pueden_dar_permisos_que_no_son_asignables_ni_inventados(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([UserPermission::GestionarUsuarios->value, UserPermission::AccederAlPanel->value, 'inventado'] as $permiso) {
            $this->guardar($this->superadmin(), $admin, [$permiso])->assertSessionHasErrors('permisos.0');
        }

        $this->assertFalse($admin->fresh()->can(UserPermission::GestionarUsuarios->value));
        $this->assertSame([], $admin->fresh()->getDirectPermissions()->pluck('name')->all());
    }

    public function test_no_se_dan_permisos_a_un_alumno_ni_a_un_superadmin(): void
    {
        $alumno = User::factory()->create()->assignRole(UserRole::Member);
        $otroSuperadmin = $this->superadmin();
        $yo = $this->superadmin();

        $this->guardar($yo, $alumno, [UserPermission::VerCuentas->value])->assertSessionHas('error');
        $this->guardar($yo, $otroSuperadmin, [UserPermission::VerCuentas->value])->assertSessionHas('error');

        $this->assertFalse($alumno->fresh()->can(UserPermission::VerCuentas->value));
        $this->assertSame([], $otroSuperadmin->fresh()->getDirectPermissions()->pluck('name')->all());
    }

    public function test_un_admin_con_el_permiso_de_gestionar_usuarios_no_puede_dar_permisos(): void
    {
        $quien = User::factory()->admin()->create();
        $quien->givePermissionTo(UserPermission::GestionarUsuarios->value);
        $admin = User::factory()->admin()->create();

        $this->guardar($quien, $admin, [UserPermission::VerCuentas->value])->assertSessionHas('error');

        $this->assertFalse($admin->fresh()->can(UserPermission::VerCuentas->value));
    }

    public function test_al_pasar_a_alumno_se_sacan_los_extra_y_al_volver_a_admin_no_vuelven(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::VerCuentas->value);
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->patch(route('admin.usuarios.rol', $admin), ['rol' => 'member']);
        $this->actingAs($superadmin)->patch(route('admin.usuarios.rol', $admin), ['rol' => 'admin']);

        $this->assertFalse($admin->fresh()->can(UserPermission::VerCuentas->value));
    }

    /* --------------------------------- Listado --------------------------------- */

    public function test_el_listado_ofrece_los_permisos_solo_de_los_administradores_y_marca_los_extra(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.test']);
        $admin->givePermissionTo([UserPermission::VerCuentas->value, UserPermission::ExportarCuentas->value]);
        $otroSuperadmin = $this->superadmin();

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee(route('admin.usuarios.permisos', $admin), false)
            ->assertSee('Permisos extra: 2')
            ->assertDontSee(route('admin.usuarios.permisos', $otroSuperadmin), false);
    }

    /* ---------------------------------- Registro ---------------------------------- */

    public function test_el_cambio_queda_en_la_auditoria_sin_datos_personales_y_sin_cambios_no_se_registra(): void
    {
        $admin = User::factory()->admin()->create();
        $superadmin = $this->superadmin();

        $this->guardar($superadmin, $admin, [UserPermission::VerCuentas->value]);
        $this->guardar($superadmin, $admin, [UserPermission::VerCuentas->value]);

        $this->assertSame(1, AuditLog::count());

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::PermisosCambiados, $registro->event);
        $this->assertSame($superadmin->id, $registro->actor_id);
        $this->assertSame($admin->id, $registro->subject_id);
        $this->assertSame([], $registro->data['permisos_anteriores']);
        $this->assertSame(['ver_cuentas'], $registro->data['permisos_nuevos']);
        $this->assertStringNotContainsString($admin->email, json_encode($registro->data));
    }

    public function test_el_servicio_lista_los_extra_sin_mezclar_los_del_rol(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo([UserPermission::VerCuentas->value, UserPermission::VerInscripciones->value]);

        $extra = app(GestionDeUsuariosService::class)->permisosExtra($admin);

        $this->assertSame([UserPermission::VerCuentas], $extra);
    }
}
