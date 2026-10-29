<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_la_app_usa_espanol_y_hora_de_argentina(): void
    {
        $this->assertSame('es', config('app.locale'));
        $this->assertSame('es', config('app.fallback_locale'));
        $this->assertSame('America/Argentina/Buenos_Aires', config('app.timezone'));
        $this->assertSame('-03:00', now()->format('P'));
    }

    public function test_los_mensajes_de_validacion_estan_en_espanol(): void
    {
        $errors = Validator::make(['email' => 'no-es-un-mail'], ['email' => 'email'])->errors();

        $this->assertSame('El campo correo electrónico no es un correo válido.', $errors->first('email'));
    }

    public function test_los_mensajes_de_autenticacion_estan_en_espanol(): void
    {
        $this->assertSame('Estas credenciales no coinciden con nuestros registros.', __('auth.failed'));
    }
}
