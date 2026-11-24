<?php

namespace Tests\Feature\Admin;

use App\Enums\UserPermission;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditoriaService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pantalla "Personas": buscar a cualquier persona (también familiares sin cuenta) y corregir su nombre y fecha de
 * nacimiento. Lo usa quien atiende un reclamo (por ejemplo, alguien que no puede registrarse porque otra persona cargó
 * mal su fecha de nacimiento). Permiso `gestionar_personas`.
 */
class PersonasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    /** Un administrador con el permiso de personas (que no trae por defecto). */
    private function atiende(array $permisosExtra = []): User
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo([UserPermission::GestionarPersonas->value, ...$permisosExtra]);

        return $admin;
    }

    /** Una madre cargada por un alumno: no tiene cuenta. */
    private function madreSinCuenta(array $cambios = []): Person
    {
        return Person::factory()->create([
            'document_number' => '20111222', 'first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => '1975-06-10',
            ...$cambios,
        ]);
    }

    /** Una inscripción del alumno con esa persona como madre. */
    private function inscripcionConMadre(Person $madre, bool $enviada = true): Inscription
    {
        $alumno = User::factory()->withDni('30111222')->create();
        $alumno->person->update(['first_name' => 'Ana', 'last_name' => 'Pérez']);

        $inscripcion = Inscription::factory()->create([
            'call_id' => Call::factory()->create()->id,
            'applicant_person_id' => $alumno->person->id,
            'reference' => 'BEC-2026-000123',
            'submitted_at' => $enviada ? now() : null,
        ]);

        HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'person_id' => $madre->id, 'relationship' => 'madre']);

        return $inscripcion;
    }

    /* -------------------------------- Permiso -------------------------------- */

    public function test_el_permiso_no_lo_trae_ningun_rol_salvo_el_superadmin(): void
    {
        $this->assertFalse(User::factory()->admin()->create()->can(UserPermission::GestionarPersonas->value));
        $this->assertTrue(User::factory()->superadmin()->create()->can(UserPermission::GestionarPersonas->value));
        $this->assertContains(UserPermission::GestionarPersonas, UserPermission::asignables());
    }

    public function test_sin_el_permiso_no_se_entra(): void
    {
        $persona = $this->madreSinCuenta();

        $this->get(route('admin.personas.index'))->assertRedirect(route('login'));

        $alumno = User::factory()->create();
        $alumno->assignRole('member');
        $sinPermiso = User::factory()->admin()->create();

        foreach ([$alumno, $sinPermiso] as $usuario) {
            $this->actingAs($usuario)->get(route('admin.personas.index'))->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.personas.ver', $persona))->assertForbidden();
            $this->actingAs($usuario)->put(route('admin.personas.actualizar', $persona), ['first_name' => 'X', 'last_name' => 'Y', 'birth_date' => '1990-01-01'])->assertForbidden();
        }

        $this->assertSame('Marta', $persona->fresh()->first_name);
    }

    public function test_el_menu_muestra_personas_solo_a_quien_tiene_el_permiso(): void
    {
        $this->actingAs($this->atiende())->get(route('admin.dashboard'))->assertSee(route('admin.personas.index'), false);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertDontSee(route('admin.personas.index'), false);
    }

    /* ------------------------------- El buscador ------------------------------ */

    public function test_sin_escribir_nada_no_lista_a_nadie(): void
    {
        $this->madreSinCuenta();

        $this->actingAs($this->atiende())->get(route('admin.personas.index'))
            ->assertOk()
            ->assertSee('Escribí un DNI o un nombre para buscar.')
            ->assertDontSee('Marta Gómez');
    }

    public function test_busca_por_dni_con_o_sin_puntos_y_por_nombre(): void
    {
        $this->madreSinCuenta();
        $admin = $this->atiende();

        foreach (['20111222', '20.111.222', 'Gómez', 'marta'] as $texto) {
            $this->actingAs($admin)->get(route('admin.personas.index', ['buscar' => $texto]))
                ->assertOk()
                ->assertSee('Marta Gómez')
                ->assertSee('Sin cuenta');
        }

        $this->actingAs($admin)->get(route('admin.personas.index', ['buscar' => '99999999']))->assertOk()->assertSee('No encontramos a nadie');
    }

    public function test_pide_al_menos_tres_caracteres(): void
    {
        $this->madreSinCuenta();

        $this->actingAs($this->atiende())->get(route('admin.personas.index', ['buscar' => 'ma']))
            ->assertSessionHasErrors('buscar')
            ->assertRedirect();
    }

    public function test_el_listado_no_muestra_la_fecha_de_nacimiento_ni_el_domicilio(): void
    {
        $this->madreSinCuenta(['street' => 'Calle Reservada', 'phone' => '2983777666']);

        $this->actingAs($this->atiende())->get(route('admin.personas.index', ['buscar' => '20111222']))
            ->assertOk()
            ->assertDontSee('10/06/1975')
            ->assertDontSee('Calle Reservada')
            ->assertDontSee('2983777666');
    }

    public function test_encuentra_tambien_a_quien_tiene_cuenta_y_a_quien_esta_dado_de_baja(): void
    {
        $conCuenta = User::factory()->withDni('30555666')->create();
        $conCuenta->person->update(['first_name' => 'Lucía', 'last_name' => 'Cuenta']);
        $baja = $this->madreSinCuenta(['document_number' => '20777888', 'first_name' => 'Elena', 'last_name' => 'Baja']);
        $baja->delete();

        $admin = $this->atiende();

        $this->actingAs($admin)->get(route('admin.personas.index', ['buscar' => '30555666']))->assertSee('Lucía Cuenta')->assertSee('Usuario');
        $this->actingAs($admin)->get(route('admin.personas.index', ['buscar' => '20777888']))->assertSee('Elena Baja')->assertSee('Dada de baja');
    }

    public function test_el_buscador_marca_las_cuentas_de_administracion(): void
    {
        $admin = User::factory()->admin()->withDni('30111111')->create();
        $admin->person->update(['first_name' => 'Adela', 'last_name' => 'Admin']);
        $super = User::factory()->superadmin()->withDni('30222222')->create();
        $super->person->update(['first_name' => 'Sara', 'last_name' => 'Super']);
        $alumno = User::factory()->withDni('30333333')->create();
        $alumno->person->update(['first_name' => 'Ana', 'last_name' => 'Alumna']);

        $quien = $this->atiende();

        $this->actingAs($quien)->get(route('admin.personas.index', ['buscar' => '30111111']))->assertSee('Adela Admin')->assertSee('Administrador');
        $this->actingAs($quien)->get(route('admin.personas.index', ['buscar' => '30222222']))->assertSee('Sara Super')->assertSee('Superadmin');
        $this->actingAs($quien)->get(route('admin.personas.index', ['buscar' => '30333333']))->assertSee('Usuario')->assertDontSee('Administrador')->assertDontSee('Superadmin');
    }

    /* -------------------------------- El detalle -------------------------------- */

    public function test_muestra_los_datos_y_donde_aparece(): void
    {
        $madre = $this->madreSinCuenta();
        $inscripcion = $this->inscripcionConMadre($madre);

        $this->actingAs($this->atiende())->get(route('admin.personas.ver', $madre))
            ->assertOk()
            ->assertSee('Marta Gómez')
            ->assertSee('10/06/1975')
            ->assertSee('Sin cuenta')
            ->assertSee('BEC-2026-000123')
            ->assertSee('Madre')
            ->assertSee('Ana Pérez')
            ->assertSee(route('admin.inscripciones.ver', $inscripcion), false);
    }

    public function test_sin_el_permiso_de_ver_inscripciones_no_se_ve_el_alumno_ni_el_enlace(): void
    {
        $madre = $this->madreSinCuenta();
        $inscripcion = $this->inscripcionConMadre($madre);

        $usuario = User::factory()->create();
        $usuario->givePermissionTo([UserPermission::AccederAlPanel->value, UserPermission::GestionarPersonas->value]);

        $this->actingAs($usuario)->get(route('admin.personas.ver', $madre))
            ->assertOk()
            ->assertSee('BEC-2026-000123')
            ->assertDontSee('Ana Pérez')
            ->assertDontSee(route('admin.inscripciones.ver', $inscripcion), false);
    }

    public function test_un_borrador_no_muestra_al_alumno_ni_el_enlace(): void
    {
        $madre = $this->madreSinCuenta();
        $inscripcion = $this->inscripcionConMadre($madre, enviada: false);

        $this->actingAs($this->atiende())->get(route('admin.personas.ver', $madre))
            ->assertOk()
            ->assertSee('Borrador')
            ->assertDontSee('Ana Pérez')
            ->assertDontSee(route('admin.inscripciones.ver', $inscripcion), false);
    }

    public function test_el_detalle_no_muestra_domicilio_ni_telefono(): void
    {
        $madre = $this->madreSinCuenta(['street' => 'Calle Reservada', 'phone' => '2983777666', 'email' => 'marta@example.test']);

        $this->actingAs($this->atiende())->get(route('admin.personas.ver', $madre))
            ->assertOk()
            ->assertDontSee('Calle Reservada')
            ->assertDontSee('2983777666')
            ->assertDontSee('marta@example.test');
    }

    public function test_a_quien_tiene_cuenta_no_se_le_ofrece_corregir(): void
    {
        $conCuenta = User::factory()->withDni('30555666')->create(['email' => 'lucia@example.test']);
        $conCuenta->person->update(['first_name' => 'Lucía', 'last_name' => 'Cuenta', 'birth_date' => '1990-01-01']);

        $this->actingAs($this->atiende())->get(route('admin.personas.ver', $conCuenta->person))
            ->assertOk()
            ->assertSee('Usuario')
            ->assertSee('lucia@example.test')
            ->assertSee('tiene cuenta propia')
            ->assertDontSee('name="birth_date"', false);
    }

    /* ------------------------------- Corregir ------------------------------- */

    public function test_corrige_el_nombre_y_la_fecha_y_queda_en_la_auditoria_sin_los_valores(): void
    {
        $madre = $this->madreSinCuenta();
        $admin = $this->atiende([UserPermission::VerAuditoria->value]);

        $this->actingAs($admin)
            ->put(route('admin.personas.actualizar', $madre), ['first_name' => 'Marta Elena', 'last_name' => 'Gómez', 'birth_date' => '1976-06-10'])
            ->assertRedirect(route('admin.personas.ver', $madre))
            ->assertSessionHas('status');

        $madre->refresh();
        $this->assertSame('Marta Elena', $madre->first_name);
        $this->assertSame('1976-06-10', $madre->birth_date->format('Y-m-d'));

        $registro = AuditLog::firstOrFail();
        $this->assertSame('persona_corregida', $registro->event->value);
        $this->assertSame($admin->id, $registro->actor_id);
        $this->assertSame($madre->id, $registro->subject_id);
        // Solo qué se corrigió, nunca los valores (son datos personales).
        $this->assertSame(['campos' => ['first_name', 'birth_date']], $registro->data);
        $this->assertStringNotContainsString('1976', json_encode($registro->data));
        $this->assertStringNotContainsString('Elena', json_encode($registro->data));

        $this->assertSame('Corrigió el nombre y la fecha de nacimiento de la persona n.º '.$madre->id.'.', app(AuditoriaService::class)->describir($registro));
        $this->actingAs($admin)->get(route('admin.auditoria.index'))->assertOk()->assertSee('Persona corregida');
    }

    public function test_si_no_cambia_nada_no_deja_registro(): void
    {
        $madre = $this->madreSinCuenta();

        $this->actingAs($this->atiende())
            ->put(route('admin.personas.actualizar', $madre), ['first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => '1975-06-10'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_no_se_corrige_a_quien_tiene_cuenta(): void
    {
        $conCuenta = User::factory()->withDni('30555666')->create();
        $conCuenta->person->update(['first_name' => 'Lucía', 'last_name' => 'Cuenta', 'birth_date' => '1990-01-01']);

        $this->actingAs($this->atiende())
            ->put(route('admin.personas.actualizar', $conCuenta->person), ['first_name' => 'Otra', 'last_name' => 'Cosa', 'birth_date' => '1980-01-01'])
            ->assertSessionHas('error');

        $this->assertSame('Lucía', $conCuenta->person->fresh()->first_name);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_valida_los_datos(): void
    {
        $madre = $this->madreSinCuenta();
        $admin = $this->atiende();

        foreach ([
            ['first_name' => '', 'last_name' => 'Gómez', 'birth_date' => '1975-06-10', 'error' => 'first_name'],
            ['first_name' => 'Marta', 'last_name' => '', 'birth_date' => '1975-06-10', 'error' => 'last_name'],
            ['first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => 'ayer', 'error' => 'birth_date'],
            ['first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => now()->addDay()->format('Y-m-d'), 'error' => 'birth_date'],
            ['first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => '1800-01-01', 'error' => 'birth_date'],
        ] as $caso) {
            $campo = $caso['error'];
            unset($caso['error']);

            $this->actingAs($admin)->put(route('admin.personas.actualizar', $madre), $caso)->assertSessionHasErrors($campo);
        }

        $this->assertSame('1975-06-10', $madre->fresh()->birth_date->format('Y-m-d'));
    }

    public function test_el_dni_y_los_demas_datos_no_se_pueden_cambiar_desde_aca(): void
    {
        $madre = $this->madreSinCuenta(['street' => 'Belgrano']);

        $this->actingAs($this->atiende())->put(route('admin.personas.actualizar', $madre), [
            'first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => '1975-06-10',
            'document_number' => '99999999', 'street' => 'Inventada', 'user_id' => 1,
        ]);

        $madre->refresh();
        $this->assertSame('20111222', $madre->document_number);
        $this->assertSame('Belgrano', $madre->street);
        $this->assertNull($madre->user_id);
    }

    /* --------------- El caso que motivó la pantalla: alguien no puede registrarse --------------- */

    public function test_el_reclamo_completo_la_fecha_cargada_estaba_mal_se_corrige_y_ya_puede_registrarse(): void
    {
        // Un alumno cargó a su madre con una fecha de nacimiento equivocada.
        $madre = $this->madreSinCuenta(['birth_date' => '1957-06-10']);
        $this->inscripcionConMadre($madre);

        $registro = [
            'dni' => '20111222', 'birth_date' => '1975-06-10', 'email' => 'marta@example.test',
            'password' => 'unaClaveLarga123', 'password_confirmation' => 'unaClaveLarga123',
        ];

        // Ella intenta registrarse con su fecha real: el sistema no la deja (y no dice por qué).
        $this->post('/register', $registro)->assertSessionHasErrors('birth_date');
        $this->assertGuest();

        // Llama a Becas: se busca su DNI, se ve qué figura y se corrige.
        $admin = $this->atiende();
        $this->actingAs($admin)->get(route('admin.personas.index', ['buscar' => '20111222']))->assertSee('Marta Gómez');
        $this->actingAs($admin)->get(route('admin.personas.ver', $madre))->assertSee('10/06/1957');
        $this->actingAs($admin)
            ->put(route('admin.personas.actualizar', $madre), ['first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => '1975-06-10'])
            ->assertSessionHas('status');

        // Ahora sí se registra, y queda vinculada a la persona que ya existía.
        $this->app['auth']->forgetGuards();
        $this->post('/register', $registro)->assertRedirect(route('panel', absolute: false));
        $this->assertAuthenticated();
        $this->assertSame(User::firstWhere('email', 'marta@example.test')->id, $madre->fresh()->user_id);
    }
}
