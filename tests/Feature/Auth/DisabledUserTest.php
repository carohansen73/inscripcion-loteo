<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisabledUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_usuario_deshabilitado_no_puede_iniciar_sesion(): void
    {
        $user = User::factory()->create();
        $user->disable();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_si_lo_deshabilitan_con_la_sesion_abierta_se_la_cierran_en_el_siguiente_pedido(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/inicio')->assertOk();

        $user->disable();

        $this->get('/inicio')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_en_la_api_un_usuario_deshabilitado_recibe_401(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->disable();

        $this->postJson('/api/inscriptions', [])->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_al_volver_a_habilitarlo_puede_entrar(): void
    {
        $user = User::factory()->create();
        $user->disable();
        $user->enable();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->disabled_at);
    }
}
