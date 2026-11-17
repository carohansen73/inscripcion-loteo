<?php

namespace Tests\Feature\Auth;

use App\Models\Person;
use App\Models\User;
use App\Services\UserRegistrationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    /**
     * @param  array<string, string>  $override
     * @return array<string, string>
     */
    private function datos(array $override = []): array
    {
        return array_merge([
            'dni' => '30111222',
            'birth_date' => '2000-05-17',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $override);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $this->post('/register', $this->datos())
            ->assertRedirect(route('panel', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertDatabaseHas('people', ['document_type' => 'DNI', 'document_number' => '30111222']);
    }

    public function test_al_registrarse_se_manda_el_mail_de_verificacion(): void
    {
        Notification::fake();

        $this->post('/register', $this->datos());

        Notification::assertSentTo(User::firstWhere('email', 'test@example.com'), VerifyEmail::class);
    }

    public function test_el_dni_se_guarda_sin_puntos_ni_espacios(): void
    {
        $this->post('/register', $this->datos(['dni' => '30.111.222']));

        $this->assertDatabaseHas('people', ['document_number' => '30111222']);
    }

    public function test_dni_invalido_o_repetido_no_registra(): void
    {
        User::factory()->withDni('30111222')->create();

        $this->post('/register', $this->datos())->assertSessionHasErrors('dni');
        $this->post('/register', $this->datos(['dni' => 'abc123']))->assertSessionHasErrors('dni');
        $this->post('/register', $this->datos(['dni' => '123']))->assertSessionHasErrors('dni');

        $this->assertGuest();
    }

    public function test_limita_a_10_registros_por_hora_desde_la_misma_ip(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->post('/register', $this->datos([
                'dni' => (string) (30000000 + $i),
                'email' => "alumno{$i}@example.com",
            ]));
            auth()->logout();
        }

        $this->post('/register', $this->datos(['dni' => '30000099', 'email' => 'otro@example.com']))
            ->assertStatus(429);

        $this->assertDatabaseMissing('people', ['document_number' => '30000099']);
    }

    public function test_si_la_persona_ya_existia_sin_cuenta_se_vincula_en_lugar_de_duplicarse(): void
    {
        $person = Person::factory()->create(['document_number' => '30111222', 'first_name' => 'Ana', 'birth_date' => '2000-05-17']);

        $this->post('/register', $this->datos())->assertRedirect(route('panel', absolute: false));

        $this->assertSame(1, Person::where('document_number', '30111222')->count());
        $this->assertSame(User::firstWhere('email', 'test@example.com')->id, $person->fresh()->user_id);
        $this->assertSame('Ana', $person->fresh()->first_name);
    }

    /* ------------------- La fecha de nacimiento (comprobación de identidad) ------------------- */

    public function test_la_pantalla_de_registro_pide_la_fecha_de_nacimiento(): void
    {
        $this->get('/register')->assertOk()->assertSee('Fecha de nacimiento')->assertSee('name="birth_date"', false);
    }

    public function test_la_fecha_de_nacimiento_se_guarda_en_la_persona(): void
    {
        $this->post('/register', $this->datos());

        $this->assertSame('2000-05-17', Person::firstWhere('document_number', '30111222')->birth_date->format('Y-m-d'));
    }

    public function test_sin_fecha_o_con_una_fecha_invalida_no_registra(): void
    {
        foreach (['', '17/05/2000', 'ayer', '1800-01-01', now()->addDay()->format('Y-m-d')] as $fecha) {
            $this->post('/register', $this->datos(['birth_date' => $fecha]))->assertSessionHasErrors('birth_date');
        }

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('people', 0);
    }

    public function test_si_el_dni_ya_estaba_cargado_la_fecha_tiene_que_coincidir(): void
    {
        $persona = Person::factory()->create(['document_number' => '30111222', 'birth_date' => '1975-03-02', 'phone' => '2983555555', 'street' => 'Belgrano']);

        $this->post('/register', $this->datos(['birth_date' => '2000-05-17']))->assertSessionHasErrors('birth_date');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertNull($persona->fresh()->user_id, 'no se quedó con la persona');
        $this->assertSame('1975-03-02', $persona->fresh()->birth_date->format('Y-m-d'), 'no se pisó la fecha');
    }

    public function test_con_la_fecha_correcta_se_vincula_a_la_persona_ya_cargada(): void
    {
        $persona = Person::factory()->create(['document_number' => '30111222', 'birth_date' => '1975-03-02', 'first_name' => 'Marta']);

        $this->post('/register', $this->datos(['birth_date' => '1975-03-02']))->assertRedirect(route('panel', absolute: false));

        $this->assertSame(User::firstWhere('email', 'test@example.com')->id, $persona->fresh()->user_id);
        $this->assertSame('Marta', $persona->fresh()->first_name);
        $this->assertSame(1, Person::where('document_number', '30111222')->count());
    }

    public function test_el_aviso_no_dice_que_hay_una_persona_cargada_ni_que_dato_fallo(): void
    {
        Person::factory()->create(['document_number' => '30111222', 'birth_date' => '1975-03-02']);

        $errores = $this->post('/register', $this->datos(['birth_date' => '2000-05-17']))
            ->assertSessionHasErrors('birth_date')
            ->getSession()->get('errors')->first('birth_date');

        $this->assertStringContainsString('No pudimos validar tus datos', $errores);
        $this->assertStringContainsString('becas@tresarroyos.gov.ar', $errores);
        $this->assertStringNotContainsString('1975', $errores);
        $this->assertStringNotContainsString('ya existe', strtolower($errores));
    }

    public function test_si_la_persona_cargada_no_tenia_fecha_se_completa_con_la_que_escribe(): void
    {
        $persona = Person::factory()->create(['document_number' => '30111222', 'birth_date' => null]);

        $this->post('/register', $this->datos(['birth_date' => '2000-05-17']))->assertRedirect(route('panel', absolute: false));

        $this->assertSame('2000-05-17', $persona->fresh()->birth_date->format('Y-m-d'));
        $this->assertSame(User::firstWhere('email', 'test@example.com')->id, $persona->fresh()->user_id);
    }

    public function test_una_persona_dada_de_baja_tambien_se_comprueba(): void
    {
        $persona = Person::factory()->create(['document_number' => '30111222', 'birth_date' => '1975-03-02']);
        $persona->delete();

        $this->post('/register', $this->datos(['birth_date' => '2000-05-17']))->assertSessionHasErrors('birth_date');
        $this->assertGuest();
    }

    public function test_equivocarse_de_fecha_cuenta_para_el_limite_de_intentos(): void
    {
        Person::factory()->create(['document_number' => '30111222', 'birth_date' => '1975-03-02']);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', $this->datos(['birth_date' => '2000-05-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)]))->assertSessionHasErrors('birth_date');
        }

        $this->post('/register', $this->datos(['birth_date' => '1975-03-02']))->assertStatus(429);
        $this->assertGuest();
    }

    public function test_el_registro_de_administradores_desde_el_panel_no_pide_fecha(): void
    {
        $usuario = app(UserRegistrationService::class)->register(['dni' => '30999888', 'email' => 'admin@example.com', 'password' => 'unaClaveLarga123']);

        $this->assertNull($usuario->person->birth_date);
    }

    public function test_el_registro_no_deja_usuarios_a_medias_si_algo_falla(): void
    {
        // Persona con ese DNI que ya tiene cuenta: debe rechazarse sin crear un usuario nuevo.
        User::factory()->withDni('30111222')->create();

        $this->post('/register', $this->datos(['email' => 'nuevo@example.com']))->assertSessionHasErrors('dni');

        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.com']);
    }

    public function test_email_repetido_no_registra(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $this->post('/register', $this->datos(['dni' => '40222333']))
            ->assertSessionHasErrors('email');
    }

    public function test_sin_verificar_el_email_no_se_accede_al_sitio_del_alumno(): void
    {
        $this->actingAs(User::factory()->unverified()->create());

        $this->get('/panel')->assertRedirect(route('verification.notice'));
        $this->getJson('/panel')->assertForbidden();
    }

    public function test_con_el_email_verificado_se_accede_a_mi_panel(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $this->get('/panel')->assertOk();
    }
}
