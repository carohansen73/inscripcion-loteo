<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->withDni('30111222')->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('30111222');
    }

    public function test_profile_information_can_be_updated(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'email' => 'test@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);

        // El email nuevo recibe el enlace para verificarlo.
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_para_cambiar_el_email_hay_que_escribir_la_clave_actual(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'viejo@example.com']);

        foreach ([[], ['current_password' => ''], ['current_password' => 'otra-clave']] as $extra) {
            $this->actingAs($user)
                ->patch('/profile', ['email' => 'nuevo@example.com', ...$extra])
                ->assertSessionHasErrors('current_password');
        }

        $this->assertSame('viejo@example.com', $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at, 'sigue verificado');
        Notification::assertNothingSent();
    }

    public function test_si_no_cambia_el_email_no_pide_la_clave_ni_manda_otro_mail(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['email' => $user->email])->assertSessionHasNoErrors();
        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertNothingSent();
    }

    public function test_el_formulario_del_perfil_pide_la_clave_actual(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk()->assertSee('name="current_password"', false);
    }

    public function test_el_dni_no_se_puede_modificar_desde_el_perfil(): void
    {
        $user = User::factory()->withDni('30111222')->create();

        $this
            ->actingAs($user)
            ->patch('/profile', [
                'email' => $user->email,
                'dni' => '99999999',
                'document_number' => '99999999',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('30111222', $user->person->fresh()->document_number);
    }

    public function test_el_menu_muestra_el_nombre_de_la_persona_o_el_email(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->assertSame('ana@example.com', $user->display_name);

        $user->person->update(['first_name' => 'Ana', 'last_name' => 'Perez']);

        $user = $user->fresh();

        $this->assertSame('Ana Perez', $user->display_name);
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Ana Perez');
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_cada_usuario_nuevo_de_la_factory_tiene_su_persona(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(Person::class, $user->person);
        $this->assertSame('DNI', $user->person->document_type);
    }
}
