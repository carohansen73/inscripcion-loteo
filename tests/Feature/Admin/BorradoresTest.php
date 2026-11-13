<?php

namespace Tests\Feature\Admin;

use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Mail\EstadoDeInscripcionCambiado;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\BorradoresService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Borradores en el panel: listado y "habilitar" para que el alumno complete y envíe tras el cierre.
 * Solo con permisos propios (por defecto, el superadmin).
 */
class BorradoresTest extends TestCase
{
    use RefreshDatabase;

    private Call $convocatoria;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seed(ScholarshipSeeder::class);
        $this->convocatoria = Call::factory()->create();
    }

    /**
     * Un alumno con su beca en ese estado (por defecto, un borrador de Estudio).
     *
     * @return array{0: User, 1: InscriptionScholarship}
     */
    private function alumno(string $dni, string $apellido, ScholarshipStatus $estado = ScholarshipStatus::Borrador, string $beca = 'study', ?Call $convocatoria = null): array
    {
        $usuario = User::factory()->withDni($dni)->create(['email' => "alumno{$dni}@example.test"]);
        $usuario->person->update(['first_name' => 'Ana', 'last_name' => $apellido]);

        $inscripcion = Inscription::factory()->create([
            'call_id' => ($convocatoria ?? $this->convocatoria)->id,
            'applicant_person_id' => $usuario->person->id,
        ]);

        $becaPedida = InscriptionScholarship::factory()->withStatus($estado)->create([
            'inscription_id' => $inscripcion->id,
            'scholarship_id' => Scholarship::firstWhere('code', $beca)->id,
        ]);

        return [$usuario, $becaPedida];
    }

    private function superadmin(): User
    {
        return User::factory()->superadmin()->create();
    }

    private function conPermisos(UserPermission ...$permisos): User
    {
        $this->seed(RoleSeeder::class);
        $usuario = User::factory()->create();
        $usuario->givePermissionTo([UserPermission::AccederAlPanel->value, ...array_map(fn ($p) => $p->value, $permisos)]);

        return $usuario;
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');

        $this->get(route('admin.borradores.index'))->assertRedirect(route('login'));
        $this->post(route('admin.borradores.habilitar', $beca))->assertRedirect(route('login'));
    }

    public function test_un_admin_comun_no_ve_ni_habilita_borradores(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.borradores.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.borradores.habilitar', $beca))->assertForbidden();

        $this->assertSame(ScholarshipStatus::Borrador, $beca->fresh()->status);
    }

    public function test_el_superadmin_los_ve_y_el_menu_tiene_el_enlace(): void
    {
        $this->alumno('30000001', 'Borradora');

        $this->actingAs($this->superadmin())->get(route('admin.borradores.index'))
            ->assertOk()->assertSee('Borradora')->assertSee(route('admin.borradores.index'), false);
    }

    public function test_el_menu_de_un_admin_comun_no_tiene_borradores(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()->assertDontSee(route('admin.borradores.index'), false);
    }

    public function test_ver_borradores_no_alcanza_para_habilitar(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');
        $lector = $this->conPermisos(UserPermission::VerBorradores);

        $this->actingAs($lector)->get(route('admin.borradores.index'))
            ->assertOk()->assertSee('Borradora')->assertDontSee(route('admin.borradores.habilitar', $beca), false);

        $this->actingAs($lector)->post(route('admin.borradores.habilitar', $beca))->assertForbidden();
        $this->assertSame(ScholarshipStatus::Borrador, $beca->fresh()->status);
    }

    public function test_los_borradores_no_se_pueden_ver_en_el_detalle(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');

        $this->actingAs($this->superadmin())->get(route('admin.inscripciones.ver', $beca->inscription_id))->assertForbidden();
    }

    /* -------------------------------- Listado --------------------------------- */

    public function test_lista_solo_los_borradores_de_la_convocatoria_actual(): void
    {
        $this->alumno('30000001', 'Borradora');
        $this->alumno('30000002', 'Enviada', ScholarshipStatus::EnRevision);
        $this->alumno('30000003', 'Retirada', ScholarshipStatus::Retirada);
        $this->alumno('30000004', 'OtroAnio', convocatoria: Call::factory()->create(['year' => 2022]));
        User::factory()->withDni('30000005')->create()->person->update(['last_name' => 'NuncaEmpezo']);

        $this->actingAs($this->superadmin())->get(route('admin.borradores.index'))
            ->assertOk()
            ->assertSee('Borradora')
            ->assertDontSee('Enviada')
            ->assertDontSee('Retirada')
            ->assertDontSee('OtroAnio')
            ->assertDontSee('NuncaEmpezo');
    }

    public function test_no_muestra_los_datos_del_borrador_solo_nombre_dni_y_beca(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');
        $beca->inscription->forceFill(['career' => 'Carrera secreta'])->save();

        $this->actingAs($this->superadmin())->get(route('admin.borradores.index'))
            ->assertOk()->assertSee('30000001')->assertSee('Beca de Estudio')->assertDontSee('Carrera secreta');
    }

    public function test_busca_y_filtra_por_beca(): void
    {
        $this->alumno('30000001', 'Gómez');
        $this->alumno('30000002', 'Pérez', beca: 'transport');
        $admin = $this->superadmin();

        $this->actingAs($admin)->get(route('admin.borradores.index', ['buscar' => 'Gómez']))
            ->assertSee('Gómez')->assertDontSee('Pérez');

        $this->actingAs($admin)->get(route('admin.borradores.index', ['buscar' => '30000002']))
            ->assertSee('Pérez')->assertDontSee('Gómez');

        $this->actingAs($admin)->get(route('admin.borradores.index', ['beca' => 'transport']))
            ->assertSee('Pérez')->assertDontSee('Gómez');
    }

    public function test_un_filtro_de_beca_invalido_se_rechaza(): void
    {
        $this->actingAs($this->superadmin())->from(route('admin.borradores.index'))
            ->get(route('admin.borradores.index', ['beca' => 'otra']))->assertSessionHasErrors('beca');
    }

    public function test_sin_borradores_avisa(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.borradores.index'))
            ->assertOk()->assertSee('No hay borradores en la convocatoria actual.');
    }

    /* -------------------------------- Habilitar --------------------------------- */

    public function test_habilitar_pasa_a_incompleta_con_el_aviso_y_guarda_quien(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');
        $admin = $this->superadmin();

        $this->actingAs($admin)->from(route('admin.borradores.index'))
            ->post(route('admin.borradores.habilitar', $beca))
            ->assertRedirect(route('admin.borradores.index'))
            ->assertSessionHas('status');

        $beca->refresh();
        $this->assertSame(ScholarshipStatus::Incompleta, $beca->status);
        $this->assertSame(BorradoresService::TEXTO_HABILITACION, $beca->decision_reason);
        $this->assertSame($admin->id, $beca->decided_by);
        $this->assertNotNull($beca->decided_at);

        $evento = InscriptionEvent::where('type', InscriptionEventType::CambiosPedidos)->sole();
        $this->assertSame('borrador', $evento->from_value);
        $this->assertSame('incompleta', $evento->to_value);
        $this->assertTrue($evento->visible_to_applicant);
    }

    public function test_habilitar_le_avisa_al_alumno_por_mail(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');

        $this->actingAs($this->superadmin())->post(route('admin.borradores.habilitar', $beca));

        Mail::assertQueued(EstadoDeInscripcionCambiado::class, fn ($mail) => $mail->hasTo('alumno30000001@example.test'));
    }

    public function test_el_habilitado_sale_del_listado_de_borradores_y_aparece_en_el_de_inscripciones_cuando_reenvia(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');
        $admin = $this->superadmin();

        $this->actingAs($admin)->post(route('admin.borradores.habilitar', $beca));

        $this->actingAs($admin)->get(route('admin.borradores.index'))->assertDontSee('Borradora');
    }

    public function test_solo_se_habilita_un_borrador(): void
    {
        [, $enviada] = $this->alumno('30000002', 'Enviada', ScholarshipStatus::EnRevision);
        [, $aprobada] = $this->alumno('30000003', 'Aprobada', ScholarshipStatus::Aprobada);
        $admin = $this->superadmin();

        $this->actingAs($admin)->post(route('admin.borradores.habilitar', $enviada))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.borradores.habilitar', $aprobada))->assertForbidden();

        $this->assertSame(ScholarshipStatus::EnRevision, $enviada->fresh()->status);
        $this->assertSame(ScholarshipStatus::Aprobada, $aprobada->fresh()->status);
    }

    public function test_habilitar_dos_veces_no_repite_nada(): void
    {
        [, $beca] = $this->alumno('30000001', 'Borradora');
        $admin = $this->superadmin();

        $this->actingAs($admin)->post(route('admin.borradores.habilitar', $beca));
        $this->actingAs($admin)->post(route('admin.borradores.habilitar', $beca))->assertForbidden();

        $this->assertSame(1, InscriptionEvent::count());
        Mail::assertQueued(EstadoDeInscripcionCambiado::class, 1);
    }

    public function test_tras_el_cierre_el_borrador_esta_bloqueado_y_habilitarlo_deja_editar(): void
    {
        $cerrada = Call::factory()->closed()->create();
        $this->convocatoria->delete();
        [$alumno, $beca] = $this->alumno('30000001', 'Borradora', convocatoria: $cerrada);

        $this->actingAs($alumno)->get(route('inscripcion.identidad'))->assertRedirect(route('panel'));

        $this->actingAs($this->superadmin())->post(route('admin.borradores.habilitar', $beca));

        $this->actingAs($alumno)->get(route('inscripcion.identidad'))->assertOk();
    }

    public function test_el_alumno_habilitado_ve_el_aviso_en_su_panel(): void
    {
        [$alumno, $beca] = $this->alumno('30000001', 'Borradora');
        $this->actingAs($this->superadmin())->post(route('admin.borradores.habilitar', $beca));

        $this->actingAs($alumno)->get(route('panel'))
            ->assertOk()->assertSee('habilitó tu inscripción')->assertSee('Incompleta');
    }

    public function test_el_propio_alumno_no_puede_habilitarse(): void
    {
        [$alumno, $beca] = $this->alumno('30000001', 'Borradora');

        $this->actingAs($alumno)->post(route('admin.borradores.habilitar', $beca))->assertForbidden();
        $this->assertSame(ScholarshipStatus::Borrador, $beca->fresh()->status);
    }
}
