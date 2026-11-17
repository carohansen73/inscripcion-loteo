<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Las cabeceras de `SecurityHeaders` llegan en las pantallas, en la API y también en los errores y redirecciones.
 */
class CabecerasDeSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function assertConCabeceras($respuesta): void
    {
        $respuesta->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $this->assertStringContainsString("frame-ancestors 'self'", $respuesta->headers->get('Content-Security-Policy'));
    }

    public function test_las_pantallas_publicas_las_traen(): void
    {
        $this->withoutVite();

        $this->assertConCabeceras($this->get('/'));
        $this->assertConCabeceras($this->get('/login'));
    }

    public function test_la_api_y_las_redirecciones_y_los_errores_las_traen(): void
    {
        $this->assertConCabeceras($this->getJson('/api/inscription/identity'));      // 401
        $this->assertConCabeceras($this->get('/panel'));                              // redirige al login
        $this->assertConCabeceras($this->get('/una-pagina-que-no-existe'));           // 404
    }

    public function test_solo_se_pide_https_cuando_ya_se_entro_por_https(): void
    {
        $this->withoutVite();

        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_una_cabecera_que_la_respuesta_ya_trae_no_se_pisa(): void
    {
        $propia = response('ok')->header('X-Frame-Options', 'DENY');

        $respuesta = (new SecurityHeaders)->handle(Request::create('/'), fn () => $propia);

        $this->assertSame('DENY', $respuesta->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $respuesta->headers->get('X-Content-Type-Options'), 'las demás se agregan igual');
    }
}
