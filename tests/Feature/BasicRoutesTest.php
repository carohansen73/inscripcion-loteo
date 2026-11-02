<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Red de seguridad de las rutas principales: acceso y configuracion de seguridad.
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
        $this->withoutVite();

        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }

    public function test_las_pantallas_privadas_redirigen_al_login(): void
    {
        foreach (['/panel', '/profile'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_el_panel_carga_con_sesion_y_la_raiz_redirige_a_el(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $this->get('/panel')->assertOk();
        $this->get('/')->assertRedirect(route('panel'));
    }

    public function test_cerrar_sesion_vuelve_al_login(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    /* ------------------------------ Configuracion de Laravel 13 ------------------------------ */

    public function test_la_configuracion_de_seguridad_de_laravel_13_esta_aplicada(): void
    {
        $this->assertSame('json', config('session.serialization'));
        $this->assertFalse(config('cache.serializable_classes'));
    }
}
