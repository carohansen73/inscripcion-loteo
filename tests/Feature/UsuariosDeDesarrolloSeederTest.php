<?php

namespace Tests\Feature;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UsuariosDeDesarrolloSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * El seeder que crea un admin y un superadmin para probar el panel en local.
 */
class UsuariosDeDesarrolloSeederTest extends TestCase
{
    use RefreshDatabase;

    private function configurar(?string $clave = 'clave-de-prueba'): void
    {
        config([
            'becas.usuarios_de_desarrollo.admin.email' => 'admin@example.test',
            'becas.usuarios_de_desarrollo.admin.password' => $clave,
            'becas.usuarios_de_desarrollo.superadmin.email' => 'super@example.test',
            'becas.usuarios_de_desarrollo.superadmin.password' => $clave,
        ]);
    }

    public function test_crea_un_admin_y_un_superadmin_verificados_con_su_clave(): void
    {
        $this->configurar();

        $this->seed(UsuariosDeDesarrolloSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $super = User::where('email', 'super@example.test')->firstOrFail();

        $this->assertTrue($admin->hasRole(UserRole::Admin->value));
        $this->assertFalse($admin->hasRole(UserRole::Superadmin->value));
        $this->assertTrue($super->hasRole(UserRole::Superadmin->value));
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('clave-de-prueba', $admin->password));
        $this->assertNotNull($admin->person);
        $this->assertTrue($admin->can(UserPermission::AccederAlPanel->value));
    }

    public function test_pueden_entrar_al_panel(): void
    {
        $this->configurar();
        $this->seed(UsuariosDeDesarrolloSeeder::class);

        $this->post(route('login'), ['email' => 'admin@example.test', 'password' => 'clave-de-prueba']);

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_se_puede_correr_de_nuevo_sin_duplicar_y_actualiza_la_clave(): void
    {
        $this->configurar('primera');
        $this->seed(UsuariosDeDesarrolloSeeder::class);

        $this->configurar('segunda');
        $this->seed(UsuariosDeDesarrolloSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@example.test')->count());
        $this->assertTrue(Hash::check('segunda', User::where('email', 'admin@example.test')->first()->password));
        $this->assertSame(2, User::count());
    }

    public function test_si_el_usuario_ya_existia_como_alumno_queda_solo_con_el_rol_nuevo(): void
    {
        $this->configurar();
        $this->seed(RoleSeeder::class);
        $existente = User::factory()->create(['email' => 'admin@example.test'])->assignRole(UserRole::Member);

        $this->seed(UsuariosDeDesarrolloSeeder::class);

        $existente->refresh();
        $this->assertTrue($existente->hasRole(UserRole::Admin->value));
        $this->assertFalse($existente->hasRole(UserRole::Member->value));
    }

    public function test_sin_clave_o_sin_email_no_crea_ese_usuario(): void
    {
        $this->configurar(null);

        $this->seed(UsuariosDeDesarrolloSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_no_corre_en_produccion(): void
    {
        $this->configurar();
        $this->app->detectEnvironment(fn () => 'production');

        // Se llama directo: `artisan db:seed` ya pide confirmación en producción antes de llegar al seeder.
        (new UsuariosDeDesarrolloSeeder)->run();

        $this->assertSame(0, User::count());
    }
}
