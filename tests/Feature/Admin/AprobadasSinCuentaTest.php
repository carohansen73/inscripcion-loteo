<?php

namespace Tests\Feature\Admin;

use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\PaymentAccount;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Aprobadas sin cuenta": inscripciones de la convocatoria actual con una beca aprobada cuyo alumno todavía no
 * cargó su cuenta de cobro.
 */
class AprobadasSinCuentaTest extends TestCase
{
    use RefreshDatabase;

    private Call $convocatoria;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([RoleSeeder::class, ScholarshipSeeder::class]);
        $this->convocatoria = Call::factory()->create();
    }

    /**
     * Una inscripción con una beca por cada estado indicado ('study' y/o 'transport' => estado).
     *
     * @param  array<string, ScholarshipStatus>  $becas
     */
    private function inscripcion(string $dni, string $nombre, array $becas, ?Call $convocatoria = null, string $decidida = '2026-12-10 10:00:00'): Inscription
    {
        $usuario = User::factory()->withDni($dni)->create(['email' => "alumno{$dni}@example.test"]);
        $usuario->person->update(['first_name' => $nombre, 'last_name' => 'Prueba', 'phone' => '2983'.$dni]);

        $inscripcion = Inscription::factory()->create([
            'call_id' => ($convocatoria ?? $this->convocatoria)->id,
            'applicant_person_id' => $usuario->person->id,
            'reference' => 'BEC-2026-'.$dni,
            'submitted_at' => now(),
        ]);

        foreach ($becas as $codigo => $estado) {
            InscriptionScholarship::factory()->withStatus($estado)->create([
                'inscription_id' => $inscripcion->id,
                'scholarship_id' => Scholarship::firstWhere('code', $codigo)->id,
                'decided_at' => $estado === ScholarshipStatus::Aprobada ? $decidida : null,
            ]);
        }

        return $inscripcion;
    }

    private function conCuenta(Inscription $inscripcion): Inscription
    {
        $cuenta = PaymentAccount::factory()->create(['person_id' => $inscripcion->applicant_person_id]);
        $inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        return $inscripcion;
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.aprobadas-sin-cuenta'))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_entra(): void
    {
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($alumno)->get(route('admin.aprobadas-sin-cuenta'))->assertForbidden();
    }

    public function test_hace_falta_el_permiso_de_ver_inscripciones(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);

        $this->actingAs($usuario)->get(route('admin.aprobadas-sin-cuenta'))->assertForbidden();

        $usuario->givePermissionTo(UserPermission::VerInscripciones->value);

        $this->actingAs($usuario->fresh())->get(route('admin.aprobadas-sin-cuenta'))->assertOk();
    }

    public function test_el_menu_tiene_el_enlace(): void
    {
        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertSee(route('admin.aprobadas-sin-cuenta'), false)
            ->assertSee('Aprobadas sin cuenta');
    }

    /* ------------------------------- Qué aparece ------------------------------- */

    public function test_lista_las_aprobadas_que_no_cargaron_la_cuenta_con_su_contacto(): void
    {
        $this->inscripcion('30000001', 'Ana', ['study' => ScholarshipStatus::Aprobada]);

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertSee('Ana Prueba')
            ->assertSee('30000001')
            ->assertSee('Beca de Estudio')
            ->assertSee('10/12/2026')
            ->assertSee('alumno30000001@example.test')
            ->assertSee('298330000001')
            ->assertSee('Falta 1 inscripción.');
    }

    public function test_no_lista_a_quien_ya_cargo_la_cuenta(): void
    {
        $this->conCuenta($this->inscripcion('30000001', 'Ana', ['study' => ScholarshipStatus::Aprobada]));
        $this->inscripcion('30000002', 'Bruno', ['study' => ScholarshipStatus::Aprobada]);

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertDontSee('Ana Prueba')
            ->assertSee('Bruno Prueba');
    }

    public function test_lista_a_quien_cargo_una_cuenta_que_fue_rechazada_con_su_motivo(): void
    {
        $inscripcion = $this->inscripcion('30000081', 'Irma', ['study' => ScholarshipStatus::Aprobada]);
        $cuenta = PaymentAccount::factory()->rechazada('Falta un número del CBU')->create(['person_id' => $inscripcion->applicant_person_id]);
        $inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertSee('Irma Prueba')
            ->assertSee('Rechazada')
            ->assertSee('Falta un número del CBU')
            ->assertSee('Falta 1 inscripción.')
            ->assertDontSee($cuenta->cbu);
    }

    public function test_quien_tiene_una_cuenta_pendiente_o_verificada_no_figura(): void
    {
        $this->conCuenta($this->inscripcion('30000082', 'Jorge', ['study' => ScholarshipStatus::Aprobada]));
        $verificada = $this->inscripcion('30000083', 'Karina', ['study' => ScholarshipStatus::Aprobada]);
        $cuenta = PaymentAccount::factory()->verificada()->create(['person_id' => $verificada->applicant_person_id]);
        $verificada->forceFill(['payment_account_id' => $cuenta->id])->save();

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertDontSee('Jorge Prueba')
            ->assertDontSee('Karina Prueba');
    }

    public function test_si_cargo_otra_cuenta_despues_de_un_rechazo_deja_de_figurar(): void
    {
        $inscripcion = $this->inscripcion('30000084', 'Lola', ['study' => ScholarshipStatus::Aprobada]);
        $rechazada = PaymentAccount::factory()->rechazada()->create(['person_id' => $inscripcion->applicant_person_id]);
        $inscripcion->forceFill(['payment_account_id' => $rechazada->id])->save();

        $nueva = PaymentAccount::factory()->create(['person_id' => $inscripcion->applicant_person_id]);
        $inscripcion->forceFill(['payment_account_id' => $nueva->id])->save();

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertDontSee('Lola Prueba');
    }

    public function test_no_lista_las_que_no_estan_aprobadas(): void
    {
        foreach (['30000011' => ScholarshipStatus::Borrador, '30000012' => ScholarshipStatus::EnRevision, '30000013' => ScholarshipStatus::Incompleta, '30000014' => ScholarshipStatus::Rechazada, '30000015' => ScholarshipStatus::Retirada] as $dni => $estado) {
            $this->inscripcion($dni, 'Nombre'.$dni, ['study' => $estado]);
        }

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertSee('Todas las inscripciones aprobadas tienen una cuenta que sirve.')
            ->assertSee('No hay aprobadas sin cuenta.');
    }

    public function test_solo_la_convocatoria_actual(): void
    {
        $anterior = Call::factory()->create(['year' => 2025, 'opens_at' => '2024-12-01', 'closes_at' => '2025-03-15']);
        $this->inscripcion('30000021', 'Vieja', ['study' => ScholarshipStatus::Aprobada], $anterior);

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertDontSee('Vieja Prueba');
    }

    public function test_una_fila_por_inscripcion_con_todas_sus_becas_aprobadas(): void
    {
        $this->inscripcion('30000031', 'Carla', [
            'study' => ScholarshipStatus::Aprobada,
            'transport' => ScholarshipStatus::Aprobada,
        ]);
        $this->inscripcion('30000032', 'Diego', [
            'study' => ScholarshipStatus::Aprobada,
            'transport' => ScholarshipStatus::EnRevision,
        ]);

        $respuesta = $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'));

        $respuesta->assertOk()->assertSee('Faltan 2 inscripciones.');
        $this->assertSame(2, $respuesta->viewData('filas')->total());

        $carla = $respuesta->viewData('filas')->firstWhere('reference', 'BEC-2026-30000031');
        $this->assertCount(2, $carla->scholarships);

        $diego = $respuesta->viewData('filas')->firstWhere('reference', 'BEC-2026-30000032');
        $this->assertCount(1, $diego->scholarships, 'solo se muestran las becas aprobadas');
    }

    public function test_las_aprobadas_hace_mas_tiempo_van_primero(): void
    {
        $this->inscripcion('30000042', 'Nueva', ['study' => ScholarshipStatus::Aprobada], decidida: '2026-12-20 10:00:00');
        $this->inscripcion('30000041', 'Vieja', ['study' => ScholarshipStatus::Aprobada], decidida: '2026-12-05 10:00:00');

        $respuesta = $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'));

        $this->assertSame(
            ['30000041', '30000042'],
            $respuesta->viewData('filas')->map(fn ($inscripcion) => $inscripcion->applicant->document_number)->all(),
        );
    }

    /* ------------------------------- Filtros ------------------------------- */

    public function test_filtra_por_beca_aprobada(): void
    {
        $this->inscripcion('30000051', 'Estudiante', ['study' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000052', 'Viajera', ['transport' => ScholarshipStatus::Aprobada]);

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta', ['beca' => 'transport']))
            ->assertOk()
            ->assertSee('Viajera Prueba')
            ->assertDontSee('Estudiante Prueba');
    }

    public function test_busca_por_dni_nombre_o_email(): void
    {
        $this->inscripcion('30000061', 'Elena', ['study' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000062', 'Fabio', ['study' => ScholarshipStatus::Aprobada]);

        foreach (['30000061', 'Elena', 'alumno30000061@'] as $texto) {
            $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta', ['buscar' => $texto]))
                ->assertOk()
                ->assertSee('Elena Prueba')
                ->assertDontSee('Fabio Prueba');
        }
    }

    public function test_un_filtro_invalido_se_rechaza(): void
    {
        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta', ['beca' => 'otra']))
            ->assertSessionHasErrors('beca');
    }

    /* ---------------------------------- Privacidad ---------------------------------- */

    public function test_no_muestra_ningun_cbu(): void
    {
        $cuenta = $this->conCuenta($this->inscripcion('30000071', 'Gabi', ['study' => ScholarshipStatus::Aprobada]))->paymentAccount;
        $this->inscripcion('30000072', 'Hugo', ['study' => ScholarshipStatus::Aprobada]);

        $this->actingAs($this->admin())->get(route('admin.aprobadas-sin-cuenta'))
            ->assertOk()
            ->assertDontSee($cuenta->cbu);
    }
}
