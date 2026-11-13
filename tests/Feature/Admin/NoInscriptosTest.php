<?php

namespace Tests\Feature\Admin;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "No inscriptos": alumnos registrados que todavía no pidieron ninguna beca en la convocatoria actual.
 */
class NoInscriptosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, ScholarshipSeeder::class]);
        Call::factory()->create();
    }

    private function alumno(string $dni, string $email, array $atributos = []): User
    {
        $usuario = User::factory()->withDni($dni)->create(['email' => $email] + $atributos);
        $usuario->assignRole(UserRole::Member);

        return $usuario;
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.no-inscriptos'))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_entra(): void
    {
        $this->actingAs($this->alumno('30000001', 'a@example.test'))->get(route('admin.no-inscriptos'))->assertForbidden();
    }

    public function test_hace_falta_el_permiso_de_ver_inscripciones(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);

        $this->actingAs($usuario)->get(route('admin.no-inscriptos'))->assertForbidden();

        $usuario->givePermissionTo(UserPermission::VerInscripciones->value);
        $this->actingAs($usuario->fresh())->get(route('admin.no-inscriptos'))->assertOk();
    }

    public function test_el_menu_tiene_el_enlace(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertSee(route('admin.no-inscriptos'), false);
    }

    public function test_lista_a_los_registrados_que_no_pidieron_ninguna_beca(): void
    {
        $this->alumno('30000001', 'sinbeca@example.test');

        $inscripto = $this->alumno('30000002', 'inscripto@example.test');
        app(InscriptionService::class)->enroll($inscripto, Scholarship::firstWhere('code', 'study'));

        $this->actingAs($this->admin())->get(route('admin.no-inscriptos'))
            ->assertOk()
            ->assertSee('sinbeca@example.test')
            ->assertSee('30000001')
            ->assertDontSee('inscripto@example.test');
    }

    public function test_no_aparecen_cuentas_sin_verificar_deshabilitadas_ni_administradores(): void
    {
        $this->alumno('30000003', 'sinverificar@example.test', ['email_verified_at' => null]);
        $this->alumno('30000004', 'deshabilitado@example.test', ['disabled_at' => now()]);
        $this->admin();

        $respuesta = $this->actingAs($this->admin())->get(route('admin.no-inscriptos'))->assertOk();

        $respuesta->assertDontSee('sinverificar@example.test')
            ->assertDontSee('deshabilitado@example.test')
            ->assertSee('No hay alumnos sin inscribirse.');
    }

    public function test_quien_se_dio_de_baja_de_todo_vuelve_a_figurar(): void
    {
        $alumno = $this->alumno('30000005', 'baja@example.test');
        $servicio = app(InscriptionService::class);
        $beca = $servicio->enroll($alumno, Scholarship::firstWhere('code', 'study'));

        $this->actingAs($this->admin())->get(route('admin.no-inscriptos'))->assertDontSee('baja@example.test');

        $servicio->withdraw($alumno, $beca);

        $this->actingAs($this->admin())->get(route('admin.no-inscriptos'))->assertSee('baja@example.test');
        $this->assertSame(1, Inscription::onlyTrashed()->count());
    }

    public function test_una_inscripcion_de_otra_convocatoria_no_cuenta(): void
    {
        $alumno = $this->alumno('30000006', 'viejo@example.test');
        Inscription::factory()->create([
            'call_id' => Call::factory()->create(['year' => 2021])->id,
            'applicant_person_id' => $alumno->person->id,
        ]);

        $this->actingAs($this->admin())->get(route('admin.no-inscriptos'))->assertSee('viejo@example.test');
    }

    public function test_busca_por_dni_email_o_nombre(): void
    {
        $this->alumno('30000007', 'buscada@example.test')->person->update(['first_name' => 'Marta', 'last_name' => 'Lopez']);
        $this->alumno('30000008', 'otra@example.test');
        $admin = $this->admin();

        foreach (['30000007', 'buscada@', 'Lopez'] as $texto) {
            $this->actingAs($admin)->get(route('admin.no-inscriptos', ['buscar' => $texto]))
                ->assertSee('buscada@example.test')->assertDontSee('otra@example.test');
        }

        $this->actingAs($admin)->get(route('admin.no-inscriptos', ['buscar' => 'inexistente']))
            ->assertSee('No hay alumnos que coincidan con la búsqueda.');
    }

    public function test_sin_convocatoria_no_lista_a_nadie(): void
    {
        Call::query()->delete();
        $this->alumno('30000009', 'alguien@example.test');

        $this->actingAs($this->admin())->get(route('admin.no-inscriptos'))
            ->assertOk()->assertDontSee('alguien@example.test');
    }

    public function test_los_mas_antiguos_salen_primero(): void
    {
        $this->alumno('30000010', 'reciente@example.test', ['created_at' => now()]);
        $this->alumno('30000011', 'antiguo@example.test', ['created_at' => now()->subMonth()]);

        $this->actingAs($this->admin())->get(route('admin.no-inscriptos'))
            ->assertSeeInOrder(['antiguo@example.test', 'reciente@example.test']);
    }
}
