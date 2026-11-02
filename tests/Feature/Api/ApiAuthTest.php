<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las rutas de /api exigen sesión, email verificado y usuario habilitado, y siempre responden JSON.
 */
class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_sesion_responde_401_en_json(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_con_sesion_responde_los_datos_del_usuario(): void
    {
        $user = User::factory()->create();
        $user->person->update(['first_name' => 'Ana', 'last_name' => 'Pérez']);

        $this->actingAs($user)->getJson('/api/user')
            ->assertOk()
            ->assertExactJson(['name' => 'Ana Pérez', 'email' => $user->email]);
    }

    public function test_sin_email_verificado_responde_403(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->getJson('/api/user')
            ->assertForbidden();
    }

    public function test_un_usuario_deshabilitado_recibe_401_y_pierde_la_sesion(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->disable();

        $this->getJson('/api/user')->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_un_usuario_habilitado_de_nuevo_vuelve_a_entrar(): void
    {
        $user = User::factory()->create();
        $user->disable();
        $user->enable();

        $this->actingAs($user)->getJson('/api/user')->assertOk();
    }
}
