<?php

namespace Tests\Feature;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Spatie\Permission\Models\Role;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Tests\TestCase;

/**
 * `php artisan becas:crear-usuario`: la forma de crear el primer superadmin (y los administradores) en el servidor.
 */
class CrearUsuarioCommandTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'ClaveSegura2026';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    /**
     * Corre el comando con los datos de un usuario nuevo pasados por pantalla (DNI, nombre, apellido y clave).
     *
     * @param  array<string, string>  $opciones
     */
    private function crear(string $email, array $opciones = ['--rol' => 'superadmin'], string $clave = self::CLAVE, string $repetida = self::CLAVE): PendingCommand
    {
        return $this->artisan('becas:crear-usuario', ['email' => $email] + $opciones + [
            '--dni' => '30111222',
            '--nombre' => 'Laura',
            '--apellido' => 'Gómez',
        ])
            ->expectsQuestion('Clave (mínimo 12 caracteres, con mayúsculas, minúsculas y números)', $clave)
            ->expectsQuestion('Repetí la clave', $repetida);
    }

    /* ------------------------------ Usuario nuevo ------------------------------ */

    public function test_crea_un_superadmin_con_su_persona_el_email_verificado_y_solo_ese_rol(): void
    {
        $this->crear('laura@tresarroyos.gov.ar')->assertSuccessful();

        $usuario = User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail();

        $this->assertNotNull($usuario->email_verified_at);
        $this->assertTrue($usuario->hasRole(UserRole::Superadmin->value));
        $this->assertFalse($usuario->hasRole(UserRole::Member->value), 'no queda además como alumno');
        $this->assertSame('30111222', $usuario->person->document_number);
        $this->assertSame('Laura', $usuario->person->first_name);
        $this->assertSame('Gómez', $usuario->person->last_name);
        $this->assertTrue(Hash::check(self::CLAVE, $usuario->password));
    }

    public function test_el_superadmin_creado_trae_todos_los_permisos_y_entra_al_panel(): void
    {
        $this->crear('laura@tresarroyos.gov.ar')->assertSuccessful();

        $usuario = User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail();

        $this->assertTrue($usuario->can(UserPermission::VerCuentas->value));
        $this->assertTrue($usuario->can(UserPermission::ExportarCuentas->value));
        $this->actingAs($usuario)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_crea_un_admin_sin_los_permisos_de_cuentas(): void
    {
        $this->crear('admin@tresarroyos.gov.ar', ['--rol' => 'admin'])->assertSuccessful();

        $usuario = User::where('email', 'admin@tresarroyos.gov.ar')->firstOrFail();

        $this->assertTrue($usuario->hasRole(UserRole::Admin->value));
        $this->assertTrue($usuario->can(UserPermission::VerInscripciones->value));
        $this->assertFalse($usuario->can(UserPermission::VerCuentas->value));
    }

    public function test_el_rol_por_defecto_es_admin(): void
    {
        $this->crear('admin@tresarroyos.gov.ar', [])->assertSuccessful();

        $this->assertTrue(User::where('email', 'admin@tresarroyos.gov.ar')->firstOrFail()->hasRole(UserRole::Admin->value));
    }

    public function test_el_email_se_guarda_en_minusculas(): void
    {
        $this->crear('Laura@TresArroyos.gov.ar')->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'laura@tresarroyos.gov.ar']);
    }

    public function test_pregunta_los_datos_que_no_se_pasaron(): void
    {
        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--rol' => 'superadmin'])
            ->expectsQuestion('DNI (solo números)', '30.111.222')
            ->expectsQuestion('Nombre', 'Laura')
            ->expectsQuestion('Apellido', 'Gómez')
            ->expectsQuestion('Clave (mínimo 12 caracteres, con mayúsculas, minúsculas y números)', self::CLAVE)
            ->expectsQuestion('Repetí la clave', self::CLAVE)
            ->assertSuccessful();

        $this->assertSame('30111222', User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail()->person->document_number);
    }

    public function test_si_el_dni_ya_estaba_como_persona_sin_cuenta_la_vincula_y_no_la_duplica(): void
    {
        $persona = Person::create(['document_type' => 'DNI', 'document_number' => '30111222', 'first_name' => 'L.', 'last_name' => 'G.']);

        $this->crear('laura@tresarroyos.gov.ar')->assertSuccessful();

        $this->assertSame(1, Person::where('document_number', '30111222')->count());
        $this->assertSame($persona->id, User::where('email', 'laura@tresarroyos.gov.ar')->firstOrFail()->person->id);
        $this->assertSame('Laura', $persona->fresh()->first_name);
    }

    /* ------------------------------ Datos inválidos ------------------------------ */

    public function test_no_crea_nada_si_las_dos_claves_no_coinciden(): void
    {
        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--rol' => 'superadmin', '--dni' => '30111222', '--nombre' => 'Laura', '--apellido' => 'Gómez'])
            ->expectsQuestion('Clave (mínimo 12 caracteres, con mayúsculas, minúsculas y números)', self::CLAVE)
            ->expectsQuestion('Repetí la clave', 'OtraClave2026X')
            ->expectsQuestion('Clave (mínimo 12 caracteres, con mayúsculas, minúsculas y números)', self::CLAVE)
            ->expectsQuestion('Repetí la clave', 'OtraClave2026X')
            ->expectsQuestion('Clave (mínimo 12 caracteres, con mayúsculas, minúsculas y números)', self::CLAVE)
            ->expectsQuestion('Repetí la clave', 'OtraClave2026X')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rechaza_una_clave_floja(): void
    {
        $this->crear('laura@tresarroyos.gov.ar', clave: 'corta', repetida: 'corta')->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rechaza_una_clave_sin_mayusculas_ni_numeros(): void
    {
        $this->crear('laura@tresarroyos.gov.ar', clave: 'clavesolominusculas', repetida: 'clavesolominusculas')->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rechaza_un_email_invalido(): void
    {
        $this->crear('esto-no-es-un-email')->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rechaza_un_dni_invalido(): void
    {
        $this->crear('laura@tresarroyos.gov.ar', ['--rol' => 'superadmin', '--dni' => '123'])->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rechaza_un_dni_que_ya_tiene_otra_cuenta(): void
    {
        User::factory()->withDni('30111222')->create();

        $this->crear('laura@tresarroyos.gov.ar')->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'laura@tresarroyos.gov.ar']);
    }

    public function test_no_se_puede_crear_un_alumno_ni_un_rol_inventado(): void
    {
        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--rol' => 'member'])->assertFailed();
        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--rol' => 'dios'])->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_avisa_que_falta_correr_el_seeder_de_roles(): void
    {
        Role::query()->delete();

        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--rol' => 'superadmin'])
            ->expectsOutputToContain('RoleSeeder')
            ->assertFailed();
    }

    /* ------------------------------ Usuario que ya existe ------------------------------ */

    public function test_si_el_email_ya_existe_solo_le_asigna_el_rol_sin_tocar_nada_mas(): void
    {
        $alumno = User::factory()->withDni('27000111')->create(['email' => 'laura@tresarroyos.gov.ar', 'email_verified_at' => null]);
        $alumno->assignRole(UserRole::Member);
        $claveAnterior = $alumno->password;

        $this->artisan('becas:crear-usuario', ['email' => 'Laura@tresarroyos.gov.ar', '--rol' => 'admin'])->assertSuccessful();

        $alumno->refresh();

        $this->assertTrue($alumno->hasRole(UserRole::Admin->value));
        $this->assertFalse($alumno->hasRole(UserRole::Member->value));
        $this->assertNotNull($alumno->email_verified_at, 'queda verificado para poder entrar');
        $this->assertSame($claveAnterior, $alumno->password, 'no se toca la clave');
        $this->assertSame('27000111', $alumno->person->document_number, 'no se toca el DNI');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_se_puede_correr_de_nuevo_sin_duplicar(): void
    {
        $this->crear('laura@tresarroyos.gov.ar')->assertSuccessful();
        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--rol' => 'superadmin'])->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame(1, Person::where('document_number', '30111222')->count());
    }

    public function test_no_habilita_una_cuenta_deshabilitada_pero_avisa(): void
    {
        $usuario = User::factory()->create(['email' => 'laura@tresarroyos.gov.ar', 'disabled_at' => now()]);

        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--rol' => 'admin'])
            ->expectsOutputToContain('deshabilitada')
            ->assertSuccessful();

        $this->assertNotNull($usuario->fresh()->disabled_at);
    }

    /* ------------------------------ Seguridad ------------------------------ */

    public function test_la_clave_no_se_muestra_en_la_salida(): void
    {
        $this->crear('laura@tresarroyos.gov.ar')
            ->doesntExpectOutputToContain(self::CLAVE)
            ->assertSuccessful();
    }

    public function test_el_comando_no_acepta_la_clave_por_argumento(): void
    {
        $this->expectException(InvalidOptionException::class);

        $this->artisan('becas:crear-usuario', ['email' => 'laura@tresarroyos.gov.ar', '--clave' => self::CLAVE])->run();
    }
}
