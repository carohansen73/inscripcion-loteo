<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_la_pantalla_de_ingreso_ofrece_registrarse(): void
    {
        $this->get('/login')
            ->assertSee('¿Todavía no tenés cuenta?')
            ->assertSee(route('register'), false);
    }

    public function test_la_pantalla_de_ingreso_avisa_que_es_un_sitio_nuevo(): void
    {
        $this->get('/login')
            ->assertSee('Estrenamos un nuevo sitio web')
            ->assertSee('registrarte nuevamente')
            ->assertDontSee('credenciales anteriores ya no son válidas');
    }

    public function test_con_credenciales_inexistentes_se_explica_que_hay_que_registrarse(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'nadie@example.com', 'password' => 'incorrecta'])
            ->assertRedirect('/login');

        $this->get('/login')
            ->assertSee('credenciales anteriores ya no son válidas')
            ->assertSee('Registrarse');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('panel', absolute: false));
    }

    public function test_las_cuentas_de_administracion_entran_directo_al_panel_de_administracion(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->superadmin()->create()] as $usuario) {
            $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
                ->assertRedirect(route('admin.dashboard', absolute: false));

            $this->post('/logout');
        }
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
