<?php

namespace Tests\Feature;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\PasoInscripcion;
use App\Enums\UserRole;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\User;
use App\Notifications\CuentaCreada;
use App\Notifications\InscripcionActualizada;
use App\Notifications\InscripcionesWeb;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AvisosPorMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Notification::fake();
    }

    private function ciudadano(array $datos = []): User
    {
        return tap(User::factory()->create($datos))->assignRole(UserRole::Ciudadano);
    }

    private function inscripcion(Persona $persona, array $datos = []): Inscripcion
    {
        return Inscripcion::create($datos + [
            'convocatoria_id' => (Convocatoria::first() ?? Convocatoria::factory()->create())->id, 'solicitante_id' => $persona->id,
            'estado' => EstadoInscripcion::EnRevision, 'canal' => CanalInscripcion::Web,
        ]);
    }

    private function revisar(Inscripcion $inscripcion, string $estado, ?string $mensaje = null)
    {
        return $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.inscripciones.update', $inscripcion), ['estado' => $estado, 'mensaje_oficina' => $mensaje])
            ->assertSessionHasNoErrors();
    }

    public function test_el_registro_manda_un_solo_mail_con_bienvenida_y_verificacion(): void
    {
        $this->post('/register', [
            'dni' => '30111222', 'fecha_nacimiento' => '2000-05-17', 'email' => 'ana@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ]);
        $usuario = auth()->user(); // la misma instancia que se acaba de crear

        Notification::assertCount(1);
        Notification::assertSentTo($usuario, VerifyEmail::class, function ($aviso) use ($usuario) {
            $this->assertStringContainsString('bienvenida', $aviso->toMail($usuario)->subject);
            $this->assertSame('Confirmá tu email', $aviso->toMail($usuario->fresh())->subject);

            return true;
        });
    }

    public function test_recuperar_la_clave_lleva_el_enlace(): void
    {
        $usuario = $this->ciudadano();
        $this->post('/forgot-password', ['email' => $usuario->email]);

        Notification::assertSentTo($usuario, ResetPassword::class, function ($aviso) use ($usuario) {
            $this->assertStringContainsString('/reset-password/'.$aviso->token, (string) $aviso->toMail($usuario)->render());

            return true;
        });
    }

    public function test_el_enlace_de_la_cuenta_creada_por_la_oficina_sirve_para_elegir_la_clave(): void
    {
        $persona = Persona::factory()->create();
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.personas.cuenta', $persona), ['email' => 'v@example.com', 'modo' => 'enlace']);
        $usuario = $persona->refresh()->usuario;
        $token = Notification::sent($usuario, CuentaCreada::class)->first()->token;
        auth()->logout();

        $this->post('/reset-password', [
            'token' => $token, 'email' => 'v@example.com', 'password' => 'lote-nuevo-1', 'password_confirmation' => 'lote-nuevo-1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));
    }

    public function test_avisa_el_cambio_de_estado_y_la_observacion_nueva_una_sola_vez(): void
    {
        $usuario = $this->ciudadano();
        $inscripcion = $this->inscripcion($usuario->persona);

        $this->revisar($inscripcion, 'incompleta', "Falta el DNI\n[link](http://malo.test) <b>x</b>");
        Notification::assertSentTo($usuario, InscripcionActualizada::class, function ($aviso) use ($usuario) {
            $html = (string) $aviso->toMail($usuario)->render();
            $this->assertStringContainsString('Falta el DNI', $html);
            $this->assertStringNotContainsString('href="http://malo.test"', $html);
            $this->assertStringNotContainsString('<b>x</b>', $html);

            return $aviso->cambioElEstado;
        });

        // Guardar sin cambios no manda nada; una observación nueva, sí.
        $this->revisar($inscripcion, 'incompleta', $inscripcion->refresh()->mensaje_oficina);
        Notification::assertSentToTimes($usuario, InscripcionActualizada::class, 1);
        $this->revisar($inscripcion, 'incompleta', 'Falta el recibo');
        Notification::assertSentToTimes($usuario, InscripcionActualizada::class, 2);

        // Al aceptarla no se repite el reclamo viejo.
        $this->revisar($inscripcion, 'aceptada', 'Falta el recibo');
        $this->assertNull(Notification::sent($usuario, InscripcionActualizada::class)->last()->mensaje);
    }

    public function test_sin_cuenta_va_al_email_de_contacto_y_sin_email_lo_dice(): void
    {
        $conEmail = $this->inscripcion(Persona::factory()->create(['email' => 'papel@example.com']));
        $sinEmail = $this->inscripcion(Persona::factory()->create(['email' => null]));

        $this->revisar($conEmail, 'aceptada');
        Notification::assertSentOnDemand(InscripcionActualizada::class, fn ($aviso, $canales, AnonymousNotifiable $a) => $a->routes['mail'] === 'papel@example.com' && ! $aviso->tieneCuenta);

        $respuesta = $this->revisar($sinEmail, 'aceptada');
        $this->assertStringContainsString('no tiene un email', $respuesta->getSession()->get('status'));
        Notification::assertCount(1);
    }

    public function test_una_presencial_avisa_recien_al_registrarla(): void
    {
        $persona = Persona::factory()->create(['email' => 'papel@example.com', 'nombre' => 'Ana', 'apellido' => 'Paz']);
        $inscripcion = $this->inscripcion($persona, ['canal' => CanalInscripcion::Presencial, 'estado' => EstadoInscripcion::Incompleta]);
        $this->actingAs(User::factory()->admin()->create());
        $url = route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::Revisar]);

        $this->post($url, ['mensaje_oficina' => 'Trae el recibo mañana']);
        Notification::assertNothingSent();

        $this->post($url, ['accion' => 'registrar', 'acepta_pliego' => '1'])->assertSessionHasNoErrors();
        Notification::assertSentOnDemandTimes(InscripcionActualizada::class, 1);
    }

    public function test_cerrar_y_habilitar_avisa_solo_a_ciudadanos_activos_y_verificados(): void
    {
        $convocatoria = Convocatoria::factory()->create();
        $usuario = $this->ciudadano();
        $this->ciudadano(['email_verified_at' => null]);
        $this->ciudadano()->disable();
        $this->actingAs(User::factory()->superadmin()->create());
        $url = route('admin.convocatoria.estado', $convocatoria);

        $this->patch($url, ['habilitar' => 0]);
        $this->patch($url, ['habilitar' => 0]); // ya estaba cerrada
        Notification::assertCount(1);
        $this->artisan('loteo:avisar-convocatoria');
        Notification::assertCount(1);

        $this->patch($url, ['habilitar' => 1]);
        Notification::assertCount(2);
        $this->assertTrue(Notification::sent($usuario, InscripcionesWeb::class)->last()->abiertas);
    }

    public function test_avisa_una_vez_cuando_abre_y_cierra_por_fecha(): void
    {
        $usuario = $this->ciudadano();
        Convocatoria::factory()->create(['apertura' => now()->addDay(), 'cierre' => now()->addDays(10)]);
        $cuantos = fn () => Notification::sent($usuario, InscripcionesWeb::class)->count();

        $this->artisan('loteo:avisar-convocatoria');
        $this->assertSame(0, $cuantos());

        $this->travel(25)->hours();
        $this->artisan('loteo:avisar-convocatoria');
        $this->artisan('loteo:avisar-convocatoria');
        $this->assertSame(1, $cuantos());

        $this->travel(9)->days();
        $this->artisan('loteo:avisar-convocatoria');
        $this->artisan('loteo:avisar-convocatoria');
        $this->assertSame(2, $cuantos());
        $this->assertFalse(Notification::sent($usuario, InscripcionesWeb::class)->last()->abiertas);
    }

    public function test_una_convocatoria_abierta_hace_dias_no_dispara_avisos(): void
    {
        $this->ciudadano();
        Convocatoria::factory()->create();

        $this->artisan('loteo:avisar-convocatoria');

        Notification::assertNothingSent();
    }
}
