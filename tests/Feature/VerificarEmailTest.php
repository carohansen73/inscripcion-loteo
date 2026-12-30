<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Recorrido completo, con el mail armado de verdad (transporte `array`: no sale a internet). */
class VerificarEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function registrarse(): User
    {
        $this->post('/register', [
            'dni' => '30111222', 'fecha_nacimiento' => '2000-05-17', 'email' => 'ana@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return User::where('email', 'ana@example.com')->sole();
    }

    private function mails()
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages();
    }

    private function enlaceDe($enviado): string
    {
        $html = $enviado->getOriginalMessage()->getHtmlBody();
        $this->assertSame(1, preg_match('/href="([^"]*\/verify-email\/[^"]*)"/', $html, $partes), 'El mail no trae el enlace.');

        return html_entity_decode($partes[1]);
    }

    public function test_el_enlace_del_mail_de_bienvenida_confirma_la_cuenta(): void
    {
        $usuario = $this->registrarse();
        $this->assertCount(1, $this->mails());
        $this->assertSame('ana@example.com', $this->mails()->first()->getOriginalMessage()->getTo()[0]->getAddress());

        $this->get('/panel')->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk();

        $this->get($this->enlaceDe($this->mails()->first()))->assertRedirect();

        $this->assertTrue($usuario->fresh()->hasVerifiedEmail());
        $this->get('/panel')->assertOk();
    }

    public function test_se_puede_pedir_otro_mail_y_ese_enlace_tambien_sirve(): void
    {
        $usuario = $this->registrarse();
        $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');

        $this->assertCount(2, $this->mails());
        $this->get($this->enlaceDe($this->mails()->last()))->assertRedirect();
        $this->assertTrue($usuario->fresh()->hasVerifiedEmail());
    }

    public function test_un_enlace_vencido_o_modificado_no_confirma(): void
    {
        $usuario = $this->registrarse();
        $enlace = $this->enlaceDe($this->mails()->first());

        $this->get($enlace.'x')->assertForbidden();
        $this->travel(config('auth.verification.expire', 60) + 1)->minutes();
        $this->get($enlace)->assertForbidden();

        $this->assertFalse($usuario->fresh()->hasVerifiedEmail());
    }

    public function test_sin_sesion_pide_ingresar_y_despues_confirma(): void
    {
        $usuario = $this->registrarse();
        $enlace = $this->enlaceDe($this->mails()->first());
        $this->post('/logout');

        $this->get($enlace)->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password'])->assertRedirect($enlace);
        $this->get($enlace)->assertRedirect();
        $this->assertTrue($usuario->fresh()->hasVerifiedEmail());
    }
}
