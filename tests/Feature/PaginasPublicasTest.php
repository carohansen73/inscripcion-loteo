<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginasPublicasTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_home_lleva_descripcion_y_vista_previa_para_compartir(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<title>Mi Lote – Mi Casa | Municipalidad de Tres Arroyos</title>', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta property="og:image" content="'.asset('img/compartir.jpg').'"', false)
            ->assertDontSee('noindex')
            ->assertSee(route('legales.privacidad'))
            ->assertSee(route('legales.terminos'));

        $this->assertFileExists(public_path('img/compartir.jpg'));
    }

    public function test_las_pantallas_privadas_no_se_indexan_ni_muestran_su_direccion(): void
    {
        $this->get(route('password.reset', 'token-secreto'))->assertOk()
            ->assertSee('noindex')->assertDontSee('canonical')->assertDontSee('og:url');

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.inicio'))
            ->assertSee('<title>Administración | Mi Lote – Mi Casa</title>', false)->assertSee('noindex');
    }

    public function test_las_paginas_legales_son_borrador_hasta_que_se_aprueben(): void
    {
        foreach (['legales.privacidad', 'legales.terminos'] as $ruta) {
            config(['loteo.legales_aprobados' => false]);
            $this->get(route($ruta))->assertOk()->assertSee('Borrador.')->assertSee('noindex');
            $this->get('/sitemap.xml')->assertDontSee(route($ruta));

            config(['loteo.legales_aprobados' => true]);
            $this->get(route($ruta))->assertOk()->assertDontSee('Borrador.')->assertDontSee('noindex');
            $this->get('/sitemap.xml')->assertSee(route($ruta));
        }
    }

    public function test_robots_y_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: '.route('sitemap'));

        $respuesta = $this->get('/sitemap.xml')->assertOk();
        $this->assertNotFalse(simplexml_load_string($respuesta->getContent()));
    }
}
