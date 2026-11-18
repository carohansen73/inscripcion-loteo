<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Las pantallas de error (resources/views/errors/) con el estilo del sitio: se muestran las nuestras, no las de Laravel.
 */
class PantallasDeErrorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Route::get('/prueba-error/{codigo}', fn (int $codigo) => abort($codigo, headers: $codigo === 429 ? ['Retry-After' => 3000] : []));
    }

    public function test_una_pagina_que_no_existe_muestra_nuestra_pantalla_404(): void
    {
        $this->get('/esto-no-existe')
            ->assertNotFound()
            ->assertSee('No encontramos la página')
            ->assertSee('Ir al inicio')
            ->assertSee('becas@tresarroyos.gov.ar');
    }

    public function test_cada_error_con_pantalla_propia_dice_lo_que_corresponde(): void
    {
        $casos = [
            401 => 'Tenés que ingresar',
            403 => 'No tenés acceso a esta página',
            419 => 'Venció la página',
            500 => 'Algo salió mal',
            503 => 'Estamos haciendo mejoras',
        ];

        foreach ($casos as $codigo => $titulo) {
            $this->get("/prueba-error/{$codigo}")->assertStatus($codigo)->assertSee($titulo)->assertSee((string) $codigo);
        }
    }

    public function test_demasiados_intentos_avisa_cuanto_hay_que_esperar(): void
    {
        $this->get('/prueba-error/429')
            ->assertStatus(429)
            ->assertSee('Hiciste demasiados intentos')
            ->assertSee('50 minutos');
    }

    public function test_un_error_sin_pantalla_propia_usa_la_generica_con_su_codigo(): void
    {
        $this->get('/prueba-error/409')->assertStatus(409)->assertSee('No pudimos completar la acción')->assertSee('409');
        $this->get('/prueba-error/502')->assertStatus(502)->assertSee('Algo salió mal')->assertSee('502');
    }

    public function test_el_limite_del_formulario_de_contacto_muestra_la_pantalla_429(): void
    {
        $datos = ['nombre' => 'Ana', 'email' => 'ana@example.com', 'telefono' => '2983 55-5555', 'mensaje' => 'Hola'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/contacto', $datos);
        }

        $this->post('/contacto', $datos)->assertStatus(429)->assertSee('Hiciste demasiados intentos');
    }

    public function test_la_pantalla_de_error_no_muestra_detalles_tecnicos(): void
    {
        $this->get('/prueba-error/500')->assertDontSee('vendor')->assertDontSee('Stack trace');
    }
}
