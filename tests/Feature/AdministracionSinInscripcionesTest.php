<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Una cuenta de administración no puede tener inscripciones (podría aprobarse a sí misma): no se promueve a quien ya
 * se inscribió, y quien administra no puede inscribirse.
 */
class AdministracionSinInscripcionesTest extends TestCase
{
    use RefreshDatabase;

    private Call $convocatoria;

    private Scholarship $estudio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->estudio = Scholarship::factory()->study()->create();
        $this->convocatoria = Call::factory()->create();
    }

    private function alumnoConInscripcion(string $dni = '40111222'): User
    {
        $alumno = User::factory()->withDni($dni)->create();
        $alumno->assignRole(UserRole::Member);

        Inscription::factory()->create([
            'call_id' => $this->convocatoria->id,
            'applicant_person_id' => $alumno->person->id,
        ]);

        return $alumno;
    }

    /* ------------------------------ No se promueve a quien se inscribió ------------------------------ */

    public function test_no_se_promueve_a_administrador_a_quien_tiene_una_inscripcion(): void
    {
        $alumno = $this->alumnoConInscripcion();

        foreach (['admin', 'superadmin'] as $rol) {
            $this->actingAs(User::factory()->superadmin()->create())
                ->patch(route('admin.usuarios.rol', $alumno), ['rol' => $rol])
                ->assertSessionHas('error');
        }

        $alumno->refresh();
        $this->assertTrue($alumno->hasRole(UserRole::Member->value));
        $this->assertFalse($alumno->hasRole(UserRole::Admin->value));
    }

    public function test_tambien_cuenta_una_inscripcion_de_otra_convocatoria_o_dada_de_baja(): void
    {
        $alumno = User::factory()->withDni('40111222')->create();
        $alumno->assignRole(UserRole::Member);

        $vieja = Inscription::factory()->create([
            'call_id' => Call::factory()->create(['year' => 2025])->id,
            'applicant_person_id' => $alumno->person->id,
        ]);
        $vieja->delete();

        $this->assertTrue($alumno->fresh()->tieneInscripciones());

        $this->actingAs(User::factory()->superadmin()->create())
            ->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin'])
            ->assertSessionHas('error');

        $this->assertTrue($alumno->fresh()->hasRole(UserRole::Member->value));
    }

    public function test_el_mensaje_explica_el_motivo(): void
    {
        $alumno = $this->alumnoConInscripcion();

        $this->actingAs(User::factory()->superadmin()->create())
            ->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin'])
            ->assertSessionHas('error', fn (string $mensaje) => str_contains($mensaje, 'no puede tener inscripciones') && str_contains($mensaje, 'aprobarse a sí mismo'));
    }

    public function test_si_no_tiene_inscripciones_si_se_promueve(): void
    {
        $alumno = User::factory()->withDni('40111222')->create();
        $alumno->person->update(['first_name' => 'Ana', 'last_name' => 'Alumna']);
        $alumno->assignRole(UserRole::Member);

        $this->actingAs(User::factory()->superadmin()->create())
            ->patch(route('admin.usuarios.rol', $alumno), ['rol' => 'admin'])
            ->assertSessionHas('status');

        $this->assertTrue($alumno->fresh()->hasRole(UserRole::Admin->value));
    }

    public function test_el_listado_lo_marca_y_no_ofrece_el_rol_de_administrador(): void
    {
        $alumno = $this->alumnoConInscripcion();
        $alumno->person->update(['first_name' => 'Ana', 'last_name' => 'Inscripta']);

        $this->actingAs(User::factory()->superadmin()->create())
            ->get(route('admin.usuarios.index', ['buscar' => 'Inscripta']))
            ->assertOk()
            ->assertSee('Tiene inscripciones')
            ->assertSee('no puede ser administrador')
            ->assertDontSee(route('admin.usuarios.rol', $alumno), false);
    }

    public function test_el_listado_ofrece_el_rol_a_quien_no_tiene_inscripciones(): void
    {
        $alumno = User::factory()->withDni('40111222')->create();
        $alumno->assignRole(UserRole::Member);

        $this->actingAs(User::factory()->superadmin()->create())
            ->get(route('admin.usuarios.index', ['buscar' => '40111222']))
            ->assertSee(route('admin.usuarios.rol', $alumno), false)
            ->assertDontSee('Tiene inscripciones');
    }

    public function test_registrar_un_administrador_con_el_dni_de_alguien_que_tiene_inscripciones_se_rechaza_y_no_deja_nada(): void
    {
        Notification::fake();
        $alumno = $this->alumnoConInscripcion('30111222');
        // Pierde la cuenta para simular una persona ya cargada con inscripciones y sin usuario asociado.
        $alumno->person->forceFill(['user_id' => null])->save();

        $this->actingAs(User::factory()->superadmin()->create())
            ->post(route('admin.usuarios.guardar'), [
                'nombre' => 'Laura', 'apellido' => 'Gómez', 'dni' => '30111222', 'email' => 'laura@tresarroyos.gov.ar', 'rol' => 'admin',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'laura@tresarroyos.gov.ar']);
    }

    public function test_el_comando_tampoco_promueve_a_quien_tiene_inscripciones(): void
    {
        $alumno = $this->alumnoConInscripcion();

        $this->artisan('becas:crear-usuario', ['email' => $alumno->email, '--rol' => 'admin'])
            ->expectsOutputToContain('inscripciones')
            ->assertFailed();

        $this->assertTrue($alumno->fresh()->hasRole(UserRole::Member->value));
    }

    public function test_un_administrador_con_inscripcion_vieja_si_puede_volver_a_alumno(): void
    {
        $admin = User::factory()->admin()->withDni('40111222')->create();
        Inscription::factory()->create(['call_id' => $this->convocatoria->id, 'applicant_person_id' => $admin->person->id]);

        $this->actingAs(User::factory()->superadmin()->create())
            ->patch(route('admin.usuarios.rol', $admin), ['rol' => 'member'])
            ->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->hasRole(UserRole::Member->value));
    }

    /* ------------------------------ Quien administra no se inscribe ------------------------------ */

    public function test_un_administrador_no_puede_inscribirse(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->superadmin()->create()] as $usuario) {
            $this->actingAs($usuario)
                ->post(route('inscripciones.store', $this->estudio->code))
                ->assertRedirect(route('panel'))
                ->assertSessionHas('error', 'Las cuentas de administración no pueden inscribirse a una beca.');
        }

        $this->assertDatabaseCount('inscriptions', 0);
    }

    public function test_un_alumno_si_puede_inscribirse(): void
    {
        $alumno = User::factory()->create();
        $alumno->assignRole(UserRole::Member);

        $this->actingAs($alumno)
            ->post(route('inscripciones.store', $this->estudio->code))
            ->assertRedirect(route('inscripcion.identidad'));

        $this->assertDatabaseCount('inscriptions', 1);
    }

    public function test_el_panel_de_un_administrador_no_ofrece_inscribirse_y_lo_explica(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('Las cuentas de administración no se inscriben')
            ->assertDontSee(route('inscripciones.store', $this->estudio->code), false);
    }

    public function test_el_panel_de_un_alumno_sigue_ofreciendo_inscribirse(): void
    {
        $alumno = User::factory()->create();
        $alumno->assignRole(UserRole::Member);

        $this->actingAs($alumno)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee(route('inscripciones.store', $this->estudio->code), false);
    }
}
