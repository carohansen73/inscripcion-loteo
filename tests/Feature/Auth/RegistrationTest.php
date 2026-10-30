<?php

namespace Tests\Feature\Auth;

use App\Models\Person;
use App\Models\User;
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
            ->assertRedirect(route('home', absolute: false));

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
        $person = Person::factory()->create(['document_number' => '30111222', 'first_name' => 'Ana']);

        $this->post('/register', $this->datos())->assertRedirect(route('home', absolute: false));

        $this->assertSame(1, Person::where('document_number', '30111222')->count());
        $this->assertSame(User::firstWhere('email', 'test@example.com')->id, $person->fresh()->user_id);
        $this->assertSame('Ana', $person->fresh()->first_name);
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

        $this->get('/inicio')->assertRedirect(route('verification.notice'));
        $this->getJson('/inicio')->assertForbidden();
    }

    public function test_con_el_email_verificado_se_accede_al_inicio(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $this->get('/inicio')->assertOk();
    }
}
