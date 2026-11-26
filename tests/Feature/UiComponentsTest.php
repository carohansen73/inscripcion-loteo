<?php

namespace Tests\Feature;

use App\Enums\ScholarshipStatus;
use App\Support\HomeCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Componentes reutilizables de la identidad visual (x-ui.*). La home que los usa está en HomePanelTest.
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
        $tarjeta = '<x-ui.scholarship-card tone="accent" tag="Todos" title="Beca transporte" description="Subsidio" period="15/12 — 15/03" %s />';

        $this->blade(sprintf($tarjeta, 'onclick="createInscription(2)"'))
            ->assertSee('role="button"', false)
            ->assertSee('tabindex="0"', false)
            ->assertSee('createInscription(2)', false)
            ->assertSee('Beca transporte')
            ->assertSee('Período de inscripción');

        $this->blade(sprintf($tarjeta, ''))
            ->assertDontSee('role="button"', false);
    }

    public function test_el_borde_de_la_tarjeta_depende_del_estado_y_no_de_la_beca(): void
    {
        // Los colores se leen de la tabla de config/becas.php (se pueden cambiar sin romper el test).
        foreach ([null, ...ScholarshipStatus::cases()] as $estado) {
            $clase = config('becas.aspecto_por_estado.'.($estado?->value ?? 'sin_iniciar').'.borde');
            $aspecto = ScholarshipStatus::aspecto($estado);
            $this->assertNotEmpty($clase);
            $this->assertSame($clase, $aspecto['borde']);

            // Aunque la beca sea de tono "accent" (rosa), manda el borde del estado.
            $this->blade('<x-ui.scholarship-card tone="accent" tag="Todos" title="Beca" description="Subsidio" :aspecto="$aspecto" />', ['aspecto' => $aspecto])
                ->assertSee($clase, false)
                ->assertDontSee('border-pink-300', false);
        }

        // Sin aspecto, el borde sale del tono y no hay encabezado.
        $this->blade('<x-ui.scholarship-card tone="accent" tag="Todos" title="Beca" description="Subsidio" />')
            ->assertSee('border-pink-300', false)
            ->assertDontSee('Sin iniciar');
    }

    public function test_el_encabezado_de_la_tarjeta_muestra_el_estado_con_su_icono_y_su_detalle(): void
    {
        // Lo que se dibuja sale de la tabla de config/becas.php (se puede cambiar sin romper el test).
        foreach ([null, ...ScholarshipStatus::cases()] as $estado) {
            $fila = config('becas.aspecto_por_estado.'.($estado?->value ?? 'sin_iniciar'));

            // El ícono tiene que existir como componente: si no, la tarjeta falla al dibujarse.
            $vista = $this->blade('<x-ui.scholarship-card tone="brand" tag="Todos" title="Beca" description="Subsidio" :aspecto="$aspecto" />', ['aspecto' => ScholarshipStatus::aspecto($estado)])
                ->assertSee($fila['titulo'])
                ->assertSee($fila['detalle'])
                ->assertSee($fila['header'], false)
                ->assertSee('<svg', false);

            // Con `icono_caja` el ícono va chico dentro de un círculo con esos colores; sin ella, solo y grande.
            if ($fila['icono_caja'] !== '') {
                $vista->assertSee('place-items-center rounded-full '.$fila['icono_caja'], false)->assertSee('h-5 w-5', false);
            } else {
                $vista->assertDontSee('place-items-center rounded-full', false)->assertSee('h-9 w-9', false);
            }
        }
    }

    public function test_el_boton_de_la_tarjeta_toma_el_color_de_su_estado(): void
    {
        foreach ([null, ...ScholarshipStatus::cases()] as $estado) {
            $color = config('becas.aspecto_por_estado.'.($estado?->value ?? 'sin_iniciar').'.boton');
            $aspecto = ScholarshipStatus::aspecto($estado);
            $this->assertNotEmpty($color);

            // Como enlace, como formulario (POST) y deshabilitado (sin URL): los tres con el color del estado.
            foreach (['action-url="/ir"', 'action-url="/ir" action-method="post"', ''] as $accion) {
                $vista = $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" action-label="Ver estado" '.$accion.' :aspecto="$aspecto" />', ['aspecto' => $aspecto])
                    ->assertSee($color, false);

                // "Sin iniciar" usa justo el color principal del sitio; los demás estados, uno propio.
                if ($estado !== null) {
                    $vista->assertDontSee('bg-brand text-white', false);
                }
            }
        }

        // El deshabilitado se ve más clarito.
        $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" action-label="Ver estado" :aspecto="$aspecto" />', ['aspecto' => ScholarshipStatus::aspecto(ScholarshipStatus::EnRevision)])
            ->assertSee('opacity-50', false);

        // Sin aspecto, el botón de siempre.
        $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" action-label="Ir" action-url="/ir" />')
            ->assertSee('bg-brand text-white', false);
    }

    public function test_la_observacion_se_corta_en_la_tarjeta_solo_si_el_formulario_la_muestra_completa(): void
    {
        $limite = (int) config('becas.observacion_en_tarjeta');
        $larga = str_repeat('a', $limite).'COLA-QUE-SE-CORTA';
        $corta = 'Falta el recibo de sueldo.';
        $tarjeta = '<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" action-label="Corregir" :observation="$texto" %s />';

        // Con botón al formulario: se corta y se ofrece verla completa ahí.
        $this->blade(sprintf($tarjeta, 'action-url="/formulario"'), ['texto' => $larga])
            ->assertDontSee('COLA-QUE-SE-CORTA')
            ->assertSee('Ver completa en el formulario');

        // Si cabe, se muestra entera y sin enlace.
        $this->blade(sprintf($tarjeta, 'action-url="/formulario"'), ['texto' => $corta])
            ->assertSee($corta)
            ->assertDontSee('Ver completa en el formulario');

        // Sin formulario adonde ir (ej. rechazada): se muestra entera, no hay otro lugar donde leerla.
        $this->blade(sprintf($tarjeta, ''), ['texto' => $larga])
            ->assertSee('COLA-QUE-SE-CORTA')
            ->assertDontSee('Ver completa en el formulario');
    }

    public function test_el_cuadro_de_la_observacion_toma_los_colores_de_su_estado(): void
    {
        foreach ([null, ...ScholarshipStatus::cases()] as $estado) {
            $fila = config('becas.aspecto_por_estado.'.($estado?->value ?? 'sin_iniciar'));
            $this->assertNotEmpty($fila['observacion']);
            $this->assertNotEmpty($fila['observacion_titulo']);

            $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" observation="Falta algo" :aspecto="$aspecto" />', ['aspecto' => ScholarshipStatus::aspecto($estado)])
                ->assertSee($fila['observacion'], false)
                ->assertSee($fila['observacion_titulo'], false);
        }

        // Incompleta: borde, fondo y título en naranja.
        $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" observation="Falta algo" :aspecto="$aspecto" />', ['aspecto' => ScholarshipStatus::aspecto(ScholarshipStatus::Incompleta)])
            ->assertSee('border-orange-500 bg-orange-50', false)
            ->assertSee('text-orange-600', false);
    }

    public function test_la_etiqueta_del_tipo_de_beca_es_siempre_del_mismo_color(): void
    {
        foreach (['brand', 'accent', 'neutral'] as $tono) {
            $this->blade('<x-ui.scholarship-card tone="'.$tono.'" tag="Todos los niveles" title="Beca" description="Subsidio" />')
                ->assertSee('bg-indigo-100 text-indigo-600', false);
        }
    }

    public function test_la_tarjeta_usa_la_misma_ilustracion_de_su_beca_en_todos_los_estados(): void
    {
        foreach (['study', 'transport', 'follow_up'] as $beca) {
            foreach ([null, ...ScholarshipStatus::cases()] as $estado) {
                $this->assertSame("ilustraciones.{$beca}", (new HomeCard($beca, null, $estado, 'Ver', '/x'))->ilustracion());
            }
        }

        // Una beca sin ilustraciones no tiene dibujo (y la tarjeta se dibuja igual).
        $this->assertNull((new HomeCard('inexistente', null, null, 'Inscribirme', '/x'))->ilustracion());

        $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" ilustracion="ilustraciones.study" />')
            ->assertSee('<svg', false)
            ->assertSee('preserveAspectRatio="xMidYMid slice"', false);

        // "Sin iniciar" se ve más gris y apagado; en revisión, con sus colores.
        foreach ([[null, true], [ScholarshipStatus::EnRevision, false]] as [$estado, $apagada]) {
            $vista = $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" ilustracion="ilustraciones.study" :aspecto="$aspecto" />', ['aspecto' => ScholarshipStatus::aspecto($estado)]);

            $apagada ? $vista->assertSee('grayscale-[60%] opacity-80', false) : $vista->assertDontSee('grayscale-[60%]', false);
        }

        $this->blade('<x-ui.scholarship-card tag="Todos" title="Beca" description="Subsidio" />')
            ->assertDontSee('preserveAspectRatio', false);
    }

    public function test_el_hero_de_la_home_muestra_titulo_botones_y_cinta(): void
    {
        $this->blade('<x-hero-home />')
            ->assertSee('Tu futuro')
            ->assertSee('Quiero mi beca')
            ->assertSee('marquee-content', false)
            ->assertSee('BECA DE ESTUDIO');
    }
}
