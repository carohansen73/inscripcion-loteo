<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Componentes reutilizables de la identidad visual (x-ui.*) y la home que los usa.
 */
class UiComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_boton_es_un_boton_sin_href_y_un_enlace_con_href(): void
    {
        $this->blade('<x-ui.button>Enviar</x-ui.button>')
            ->assertSee('<button type="button"', false)
            ->assertSee('Enviar');

        $this->blade('<x-ui.button href="/inicio">Ir</x-ui.button>')
            ->assertSee('<a href="/inicio"', false)
            ->assertDontSee('<button', false);
    }

    public function test_el_boton_respeta_variante_y_atributos(): void
    {
        $this->blade('<x-ui.button variant="gradient" type="submit" class="w-full">Ok</x-ui.button>')
            ->assertSee('bg-brand-gradient', false)
            ->assertSee('w-full', false)
            ->assertSee('type="submit"', false);
    }

    public function test_el_boton_tiene_destello_solo_si_se_pide(): void
    {
        $this->blade('<x-ui.button shine>Ok</x-ui.button>')->assertSee('btn-shine', false);
        $this->blade('<x-ui.button shine href="/x">Ok</x-ui.button>')->assertSee('btn-shine', false);
        $this->blade('<x-ui.button>Ok</x-ui.button>')->assertDontSee('btn-shine', false);
    }

    public function test_el_badge_tiene_version_con_borde_y_punto(): void
    {
        $this->blade('<x-ui.badge tone="accent">Etiqueta</x-ui.badge>')
            ->assertSee('bg-pink-100', false);

        $this->blade('<x-ui.badge outline>Abiertas</x-ui.badge>')
            ->assertSee('border-brand/40', false)
            ->assertSee('aria-hidden="true"', false);
    }

    public function test_el_titulo_de_seccion_muestra_subtitulo_solo_si_se_pasa(): void
    {
        $this->blade('<x-ui.section-heading title="Trámites" subtitle="Elegí uno" />')
            ->assertSee('<h2', false)
            ->assertSee('Trámites')
            ->assertSee('Elegí uno');

        $this->blade('<x-ui.section-heading title="Trámites" />')
            ->assertDontSee('<p', false);
    }

    public function test_los_campos_tienen_version_clara_y_oscura(): void
    {
        $this->blade('<x-ui.input name="nombre" />')
            ->assertSee('type="text"', false)
            ->assertSee('bg-white', false);

        $this->blade('<x-ui.input dark name="email" type="email" />')
            ->assertSee('type="email"', false)
            ->assertSee('bg-neutral-800', false);

        $this->blade('<x-ui.textarea dark name="mensaje">Hola</x-ui.textarea>')
            ->assertSee('<textarea', false)
            ->assertSee('rows="4"', false)
            ->assertSee('Hola');
    }

    public function test_la_tarjeta_es_un_boton_accesible_solo_si_tiene_onclick(): void
    {
        $tarjeta = '<x-ui.scholarship-card tone="accent" image="transporte.png" tag="Todos" title="Beca transporte" description="Subsidio" period="15/12 — 15/03" %s />';

        $this->blade(sprintf($tarjeta, 'onclick="createInscription(2)"'))
            ->assertSee('role="button"', false)
            ->assertSee('tabindex="0"', false)
            ->assertSee('createInscription(2)', false)
            ->assertSee('Beca transporte')
            ->assertSee('Período de inscripción')
            ->assertSee('img/transporte.png', false);

        $this->blade(sprintf($tarjeta, ''))
            ->assertDontSee('role="button"', false);
    }

    public function test_el_hero_dibuja_la_cinta_solo_si_hay_mensajes(): void
    {
        $this->blade('<x-ui.hero :marquee="[\'BECA DE ESTUDIO\']"><x-slot:title>Hola</x-slot:title></x-ui.hero>')
            ->assertSee('marquee-content', false)
            ->assertSee('BECA DE ESTUDIO');

        $this->blade('<x-ui.hero><x-slot:title>Hola</x-slot:title></x-ui.hero>')
            ->assertDontSee('marquee-content', false);
    }

    public function test_la_home_muestra_una_tarjeta_por_beca_activa(): void
    {
        $this->withoutVite();

        Scholarship::factory()->study()->create();
        Scholarship::factory()->transport()->create();

        $this->actingAs(User::factory()->create())
            ->get('/inicio')
            ->assertOk()
            ->assertSee('Beca estudio')
            ->assertSee('Beca transporte')
            ->assertSee('Seguimiento académico')
            ->assertSee('Tu futuro', false)
            ->assertSee('¿Necesitás ayuda?');
    }

    public function test_la_home_no_muestra_las_becas_inactivas(): void
    {
        $this->withoutVite();

        Scholarship::factory()->study()->create();
        Scholarship::factory()->transport()->create(['is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->get('/inicio')
            ->assertSee('Apoyo económico para estudios superiores')
            ->assertDontSee('Subsidio para movilidad al establecimiento');
    }
}
