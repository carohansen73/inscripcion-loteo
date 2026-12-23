<?php

namespace Tests\Feature\Auth;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_el_seeder_crea_los_roles_y_se_puede_correr_dos_veces(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertEqualsCanonicalizing(['ciudadano', 'administrador', 'superadmin'], Role::pluck('name')->all());
        $this->assertSame(count(UserPermission::cases()), Permission::count());
    }

    public function test_el_superadmin_tiene_todos_los_permisos_y_el_ciudadano_ninguno(): void
    {
        $this->assertCount(count(UserPermission::cases()), Role::findByName(UserRole::Superadmin->value)->permissions);
        $this->assertCount(0, Role::findByName(UserRole::Ciudadano->value)->permissions);
    }

    public function test_el_administrador_entra_al_panel_pero_no_gestiona_usuarios(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->can(UserPermission::AccederAlPanel->value));
        $this->assertFalse($admin->can(UserPermission::GestionarUsuarios->value));
    }

    public function test_un_ciudadano_no_entra_al_panel_de_administracion(): void
    {
        $ciudadano = User::factory()->create()->assignRole(UserRole::Ciudadano);

        $this->actingAs($ciudadano)->get(route('admin.inicio'))->assertForbidden();
    }

    public function test_un_usuario_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.inicio'))->assertRedirect(route('login'));
    }

    public function test_el_administrador_entra_a_su_panel_y_el_ciudadano_al_suyo(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.inicio'))->assertOk();
        $this->actingAs(User::factory()->create()->assignRole(UserRole::Ciudadano))->get(route('panel'))->assertOk();
    }
}
