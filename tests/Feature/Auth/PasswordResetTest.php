<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_la_respuesta_es_la_misma_exista_o_no_la_cuenta(): void
    {
        Notification::fake();

        $existente = User::factory()->create(['email' => 'hay@example.test']);

        $conCuenta = $this->post('/forgot-password', ['email' => $existente->email]);
        $sinCuenta = $this->post('/forgot-password', ['email' => 'no-hay@example.test']);

        // Ni el mensaje ni los errores permiten distinguir si el email tiene cuenta.
        $conCuenta->assertSessionHasNoErrors();
        $sinCuenta->assertSessionHasNoErrors();
        $this->assertSame($conCuenta->getSession()->get('status'), $sinCuenta->getSession()->get('status'));
        $this->assertStringContainsString('Si ese email tiene una cuenta', $sinCuenta->getSession()->get('status'));

        Notification::assertSentToTimes($existente, ResetPassword::class, 1);
        Notification::assertCount(1);
    }

    public function test_pedir_el_enlace_tiene_un_limite_por_email_y_por_ip(): void
    {
        Notification::fake();

        // Por email: el cuarto pedido seguido para la misma casilla se frena.
        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['email' => 'uno@example.test'])->assertSessionHasNoErrors();
        }
        $this->post('/forgot-password', ['email' => 'uno@example.test'])->assertStatus(429);

        // Por IP: con emails distintos, el pedido 11 desde la misma IP se frena (ya van 3 de los de arriba).
        for ($i = 0; $i < 7; $i++) {
            $this->post('/forgot-password', ['email' => "otro{$i}@example.test"])->assertSessionHasNoErrors();
        }
        $this->post('/forgot-password', ['email' => 'otro8@example.test'])->assertStatus(429);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
