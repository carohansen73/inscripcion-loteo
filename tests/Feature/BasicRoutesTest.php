<?php

namespace Tests\Feature;

use App\Mail\ContactInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Red de seguridad de las rutas principales: acceso, contacto y configuracion de seguridad.
 */
class BasicRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_health_check_responde(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_la_raiz_y_el_login_son_publicos(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }

    public function test_las_pantallas_privadas_redirigen_al_login(): void
    {
        foreach (['/inicio', '/dashboard', '/profile', '/inscripciones/1/paso/1', '/contacto/enviar'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_la_api_responde_401_sin_sesion(): void
    {
        $this->postJson('/api/inscriptions')->assertUnauthorized();
        $this->getJson('/api/inscriptions/1/student-profile/me')->assertUnauthorized();
        $this->postJson('/api/inscriptions/1/student-profile')->assertUnauthorized();
        $this->getJson('/api/inscriptions/1/parent-profile?type=mother')->assertUnauthorized();
        $this->postJson('/api/inscriptions/1/parent-profile')->assertUnauthorized();
        $this->getJson('/api/inscriptions/1/academic')->assertUnauthorized();
        $this->getJson('/api/inscriptions/1/required-files')->assertUnauthorized();
    }

    public function test_el_dashboard_y_el_home_cargan_con_sesion(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')->assertOk();
        $this->get('/inicio')->assertOk();
    }

    public function test_cerrar_sesion_vuelve_al_login(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    /* ------------------------------ Contacto ------------------------------ */

    public function test_el_formulario_de_contacto_envia_el_mail_a_becas(): void
    {
        Mail::fake();

        $this->actingAs(User::factory()->create())
            ->get('/contacto/enviar?'.http_build_query([
                'nombre' => 'Ana',
                'apellido' => 'Perez',
                'email' => 'ana@example.com',
                'telefono' => '2983555555',
                'mensaje' => 'Quiero consultar los requisitos.',
            ]))
            ->assertSessionHas('contacto_ok');

        Mail::assertSent(ContactInquiry::class, fn (ContactInquiry $mail) => $mail->hasTo('becas@tresarroyos.gov.ar')
            && $mail->hasReplyTo('ana@example.com')
            && $mail->nombre === 'Ana');
    }

    public function test_el_formulario_de_contacto_valida_los_campos(): void
    {
        Mail::fake();

        $this->actingAs(User::factory()->create())
            ->get('/contacto/enviar')
            ->assertSessionHasErrors(['nombre', 'apellido', 'email', 'mensaje']);

        Mail::assertNothingSent();
    }

    /* ------------------------------ Configuracion de Laravel 13 ------------------------------ */

    public function test_la_configuracion_de_seguridad_de_laravel_13_esta_aplicada(): void
    {
        $this->assertSame('json', config('session.serialization'));
        $this->assertFalse(config('cache.serializable_classes'));
    }
}
