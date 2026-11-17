<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        // Ruta de prueba protegida como van a estar las del panel de administración.
        Route::middleware(['web', 'auth', 'verified', 'role:'.UserRole::adminPanel()])
            ->get('/_solo-admin', fn () => 'ok');
    }

    public function test_el_seeder_crea_los_tres_roles_y_se_puede_correr_dos_veces(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['member', 'admin', 'superadmin'],
            Role::pluck('name')->all()
        );
    }

    public function test_quien_se_registra_queda_con_rol_member(): void
    {
        $this->post('/register', [
            'dni' => '30111222',
            'birth_date' => '2000-05-17',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertTrue(User::firstWhere('email', 'ana@example.com')->hasRole(UserRole::Member));
    }

    public function test_un_member_no_entra_a_rutas_de_admin(): void
    {
        $member = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($member)->get('/_solo-admin')->assertForbidden();
    }

    public function test_un_usuario_sin_sesion_va_al_login(): void
    {
        $this->get('/_solo-admin')->assertRedirect(route('login'));
    }

    public function test_admin_y_superadmin_entran_a_rutas_de_admin(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/_solo-admin')->assertOk();
        $this->actingAs(User::factory()->superadmin()->create())->get('/_solo-admin')->assertOk();
    }
}
