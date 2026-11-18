<?php

namespace Tests\Feature;

use App\Mail\ContactInquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $override
     * @return array<string, string>
     */
    private function datos(array $override = []): array
    {
        return array_merge([
            'nombre' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'telefono' => '2983 55-5555',
            'mensaje' => '¿Hasta cuándo puedo inscribirme?',
        ], $override);
    }

    public function test_la_home_muestra_telefono_whatsapp_horario_y_mail_de_la_configuracion(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertSee('2983-555555')
            ->assertSee('2983-444444')
            ->assertSee('Lunes a viernes de 9 a 17 hs')
            ->assertSee('becas@tresarroyos.gov.ar');
    }

    public function test_si_un_dato_de_contacto_queda_vacio_no_se_muestra_esa_linea(): void
    {
        $this->withoutVite();
        config(['becas.datos_de_contacto.whatsapp' => '', 'becas.datos_de_contacto.horario' => null]);

        $this->get('/')
            ->assertDontSee('2983-444444')
            ->assertDontSee('Horario de atención')
            ->assertSee('Llamanos');
    }

    public function test_el_mail_no_convierte_en_enlaces_ni_imagenes_lo_que_escribe_quien_consulta(): void
    {
        $mail = new ContactInquiry(
            nombre: 'Ana [clic](http://malo.test/nombre) | x',
            email: 'ana@example.com',
            telefono: '2983 55-5555',
            mensaje: 'Hola [pagá acá](http://malo.test/pago) <script>alert(1)</script>
![](http://malo.test/pixel.png)
**negrita**',
        );

        $html = $mail->render();

        $this->assertStringNotContainsString('href="http://malo.test', $html);
        $this->assertStringNotContainsString('<img src="http://malo.test', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<strong>negrita', $html);
        // El texto sí se ve, tal como lo escribió.
        $this->assertStringContainsString('[pagá acá](http://malo.test/pago)', $html);
    }

    public function test_la_consulta_se_manda_por_mail_con_el_nombre_en_el_asunto(): void
    {
        Mail::fake();

        $this->post('/contacto', $this->datos())->assertSessionHas('contacto_ok');

        Mail::assertSent(ContactInquiry::class, function (ContactInquiry $mail) {
            return $mail->nombre === 'Ana Pérez'
                && $mail->hasReplyTo('ana@example.com')
                && $mail->envelope()->subject === 'Consulta de becas — Ana Pérez';
        });
    }

    public function test_la_consulta_va_al_mail_de_contacto_de_la_configuracion_y_la_home_lo_muestra(): void
    {
        Mail::fake();
        $this->withoutVite();
        config(['becas.mails.contacto' => 'oficina@example.test']);

        $this->post('/contacto', $this->datos());

        Mail::assertSent(ContactInquiry::class, fn (ContactInquiry $mail) => $mail->hasTo('oficina@example.test'));
        $this->get('/')->assertSee('oficina@example.test');
    }

    public function test_exige_los_datos_y_no_manda_nada_si_son_invalidos(): void
    {
        Mail::fake();

        $this->post('/contacto', $this->datos(['email' => 'no-es-un-mail']))->assertSessionHasErrors('email');
        $this->post('/contacto', $this->datos(['mensaje' => '']))->assertSessionHasErrors('mensaje');
        $this->post('/contacto', $this->datos(['telefono' => 'llamame']))->assertSessionHasErrors('telefono');
        $this->post('/contacto', $this->datos(['nombre' => "Ana\r\nBcc: otro@example.com"]))->assertSessionHasErrors('nombre');

        Mail::assertNothingSent();
    }

    public function test_nombre_email_telefono_y_mensaje_son_obligatorios(): void
    {
        $this->post('/contacto', [])
            ->assertSessionHasErrors(['nombre', 'email', 'telefono', 'mensaje']);
    }

    public function test_el_formulario_de_la_home_apunta_a_la_ruta_de_contacto(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertSee('action="'.route('contacto.enviar').'"', false)
            ->assertSee('name="mensaje"', false);
    }

    public function test_limita_a_5_consultas_por_hora_desde_la_misma_ip(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/contacto', $this->datos())->assertSessionHas('contacto_ok');
        }

        $this->post('/contacto', $this->datos())->assertStatus(429);
        Mail::assertSentCount(5);
    }
}
