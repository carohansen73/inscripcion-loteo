<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Persona;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    /** @param array<string, mixed> $cambios */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'dni' => '30111222',
            'fecha_nacimiento' => '2000-05-17',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $cambios);
    }

    public function test_la_pantalla_de_registro_se_muestra(): void
    {
        $this->get('/register')->assertOk()->assertSee('name="fecha_nacimiento"', false);
    }

    public function test_un_ciudadano_nuevo_se_registra_con_su_persona_y_rol(): void
    {
        Event::fake([Registered::class]);

        $this->post('/register', $this->datos())->assertRedirect(route('panel', absolute: false));

        $this->assertAuthenticated();
        $usuario = User::firstWhere('email', 'ana@example.com');
        $this->assertTrue($usuario->hasRole(UserRole::Ciudadano));
        $this->assertSame('30111222', $usuario->persona->dni);
        $this->assertSame('2000-05-17', $usuario->persona->fecha_nacimiento->format('Y-m-d'));
        Event::assertDispatched(Registered::class);
    }

    public function test_el_dni_se_guarda_solo_con_numeros(): void
    {
        $this->post('/register', $this->datos(['dni' => '30.111.222']));

        $this->assertDatabaseHas('personas', ['dni' => '30111222']);
    }

    public function test_el_dni_de_alguien_con_cuenta_se_rechaza(): void
    {
        User::factory()->conDni('30111222')->create();

        $this->post('/register', $this->datos())->assertSessionHasErrors('dni');

        $this->assertSame(1, User::count());
    }

    public function test_el_dni_tiene_que_tener_7_u_8_numeros(): void
    {
        $this->post('/register', $this->datos(['dni' => '123']))->assertSessionHasErrors('dni');
    }

    public function test_si_la_persona_ya_estaba_cargada_sin_cuenta_y_la_fecha_coincide_se_vincula(): void
    {
        $persona = Persona::factory()->create(['dni' => '30111222', 'nombre' => 'Ana', 'fecha_nacimiento' => '2000-05-17']);

        $this->post('/register', $this->datos())->assertRedirect(route('panel', absolute: false));

        $this->assertSame(1, Persona::where('dni', '30111222')->count());
        $this->assertSame(User::firstWhere('email', 'ana@example.com')->id, $persona->fresh()->usuario_id);
        $this->assertSame('Ana', $persona->fresh()->nombre);
    }

    public function test_si_la_fecha_no_coincide_no_se_queda_con_la_persona_y_no_dice_que_dato_fallo(): void
    {
        $persona = Persona::factory()->create(['dni' => '30111222', 'fecha_nacimiento' => '1975-03-02']);

        $this->post('/register', $this->datos())->assertSessionHasErrors('fecha_nacimiento');

        $this->assertGuest();
        $this->assertSame(0, User::count());
        $this->assertNull($persona->fresh()->usuario_id);
        $this->assertSame('1975-03-02', $persona->fresh()->fecha_nacimiento->format('Y-m-d'));
    }

    public function test_si_la_persona_cargada_no_tenia_fecha_se_completa_con_la_que_escribe(): void
    {
        $persona = Persona::factory()->create(['dni' => '30111222', 'fecha_nacimiento' => null]);

        $this->post('/register', $this->datos())->assertRedirect(route('panel', absolute: false));

        $this->assertSame('2000-05-17', $persona->fresh()->fecha_nacimiento->format('Y-m-d'));
    }

    public function test_la_fecha_de_nacimiento_se_valida(): void
    {
        foreach (['', '17/05/2000', '1850-01-01', '2999-01-01'] as $fecha) {
            $this->post('/register', $this->datos(['fecha_nacimiento' => $fecha]))->assertSessionHasErrors('fecha_nacimiento');
        }
    }

    public function test_el_email_repetido_se_rechaza(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/register', $this->datos(['dni' => '30999888']))->assertSessionHasErrors('email');
    }
}
