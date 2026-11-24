<?php

namespace Tests\Feature\Admin;

use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\Institution;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Listados de inscripciones del panel de administración (Estudio y Transporte).
 */
class ListadoDeInscripcionesTest extends TestCase
{
    use RefreshDatabase;

    private int $dni = 30000000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ScholarshipSeeder::class);
        Call::factory()->create();
    }

    /**
     * Crea un alumno con su beca pedida en ese estado, ya "enviada" (con número y fecha).
     */
    private function inscribir(string $codigoDeBeca, ScholarshipStatus $estado, array $persona = [], array $inscripcion = []): void
    {
        $usuario = User::factory()->withDni((string) $this->dni++)->create();
        $usuario->person->update($persona + ['first_name' => 'Ana', 'last_name' => 'Pérez']);

        $beca = app(InscriptionService::class)->enroll($usuario, Scholarship::firstWhere('code', $codigoDeBeca));
        $beca->forceFill(['status' => $estado])->save();
        $beca->inscription->forceFill($inscripcion + [
            'reference' => 'BEC-2026-'.str_pad((string) $beca->inscription->id, 6, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
        ])->save();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.inscripciones.estudio'))->assertRedirect(route('login'));
        $this->get(route('admin.inscripciones.transporte'))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_entra(): void
    {
        $this->seed(RoleSeeder::class);
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($alumno)->get(route('admin.inscripciones.estudio'))->assertForbidden();
        $this->actingAs($alumno)->get(route('admin.inscripciones.transporte'))->assertForbidden();
    }

    public function test_entrar_al_panel_no_alcanza_hace_falta_el_permiso_de_ver_inscripciones(): void
    {
        $this->seed(RoleSeeder::class);
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);

        $this->actingAs($usuario)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($usuario)->get(route('admin.inscripciones.estudio'))->assertForbidden();

        $usuario->givePermissionTo(UserPermission::VerInscripciones->value);
        $this->actingAs($usuario->fresh())->get(route('admin.inscripciones.estudio'))->assertOk();
    }

    public function test_admin_y_superadmin_entran_y_el_menu_tiene_los_dos_listados(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertSee(route('admin.inscripciones.estudio'), false)
            ->assertSee(route('admin.inscripciones.transporte'), false);

        $this->actingAs(User::factory()->superadmin()->create())->get(route('admin.inscripciones.transporte'))->assertOk();
    }

    public function test_el_menu_no_muestra_los_listados_a_quien_no_tiene_el_permiso(): void
    {
        $this->seed(RoleSeeder::class);
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);

        $this->actingAs($usuario)->get(route('admin.dashboard'))
            ->assertDontSee(route('admin.inscripciones.estudio'), false);
    }

    /* ------------------------------- Contenido -------------------------------- */

    public function test_cada_listado_muestra_solo_su_beca(): void
    {
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'Estudiosa']);
        $this->inscribir('transport', ScholarshipStatus::EnRevision, ['last_name' => 'Viajera']);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertSee('Estudiosa')->assertDontSee('Viajera')->assertSee('Carrera');

        $this->actingAs($this->admin())->get(route('admin.inscripciones.transporte'))
            ->assertSee('Viajera')->assertDontSee('Estudiosa')->assertDontSee('Carrera');
    }

    public function test_cada_listado_tiene_su_boton_para_descargar_el_excel_de_esa_beca(): void
    {
        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertSee('Descargar Excel')
            ->assertSee(e(route('admin.exportar-inscripciones.descargar', ['beca' => 'study'])), false);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.transporte'))
            ->assertSee(e(route('admin.exportar-inscripciones.descargar', ['beca' => 'transport'])), false);
    }

    public function test_el_boton_de_descarga_lleva_el_estado_elegido(): void
    {
        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio', ['estado' => 'aprobada']))
            ->assertSee('Descargar Excel (Aprobada)')
            ->assertSee(e(route('admin.exportar-inscripciones.descargar', ['beca' => 'study', 'estado' => 'aprobada'])), false);
    }

    public function test_no_aparecen_borradores_ni_retiradas(): void
    {
        $this->inscribir('study', ScholarshipStatus::Borrador, ['last_name' => 'Borradora']);
        $this->inscribir('study', ScholarshipStatus::Retirada, ['last_name' => 'Retirada']);
        $this->inscribir('study', ScholarshipStatus::Aprobada, ['last_name' => 'Aprobada']);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertSee('Aprobada')
            ->assertDontSee('Borradora')
            ->assertDontSee('Retirada');
    }

    public function test_muestra_numero_dni_institucion_carrera_estado_y_fecha(): void
    {
        $institucion = Institution::factory()->create(['name' => 'Instituto Sol']);
        $this->inscribir('study', ScholarshipStatus::Incompleta, ['last_name' => 'Gómez'], [
            'institution_id' => $institucion->id,
            'career' => 'Enfermería',
            'reference' => 'BEC-2026-000099',
            'submitted_at' => '2026-12-03 10:30:00',
        ]);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertSee('BEC-2026-000099')
            ->assertSee('30000000')
            ->assertSee('Instituto Sol')
            ->assertSee('Enfermería')
            ->assertSee('Incompleta')
            ->assertSee('03/12/2026 10:30');
    }

    public function test_solo_se_ven_las_de_la_convocatoria_actual(): void
    {
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'Actual']);

        $vieja = Call::factory()->create(['year' => 2020]);
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'Antigua']);
        Inscription::where('applicant_person_id', Person::where('document_number', '30000001')->value('id'))
            ->update(['call_id' => $vieja->id]);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertSee('Actual')->assertDontSee('Antigua');
    }

    public function test_sin_inscripciones_avisa(): void
    {
        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertOk()->assertSee('Todavía no hay inscripciones enviadas');
    }

    public function test_pagina_de_a_25_y_conserva_los_filtros_en_los_enlaces(): void
    {
        for ($i = 0; $i < 27; $i++) {
            $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'Masiva']);
        }

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio', ['buscar' => 'Masiva']))
            ->assertOk()
            ->assertSee('buscar=Masiva&amp;page=2', false);
    }

    /* -------------------------------- Filtros --------------------------------- */

    public function test_busca_por_apellido_dni_cuil_y_numero(): void
    {
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'Rodríguez', 'cuil' => '27301112223'], ['reference' => 'BEC-2026-000777']);
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'Zapata']);

        foreach (['Rodríguez', '30000000', '27301112223', 'BEC-2026-000777', 'Ana Rodríguez'] as $busqueda) {
            $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio', ['buscar' => $busqueda]))
                ->assertSee('BEC-2026-000777');
        }

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio', ['buscar' => 'Rodríguez']))
            ->assertDontSee('Zapata');
    }

    public function test_la_busqueda_trata_el_porcentaje_como_texto(): void
    {
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'Común']);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio', ['buscar' => '%']))
            ->assertSee('No hay inscripciones que coincidan');
    }

    public function test_filtra_por_estado(): void
    {
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'EnRev']);
        $this->inscribir('study', ScholarshipStatus::Aprobada, ['last_name' => 'Aprob']);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio', ['estado' => 'aprobada']))
            ->assertSee('Aprob')->assertDontSee('EnRev');
    }

    public function test_filtra_por_institucion(): void
    {
        $sol = Institution::factory()->create(['name' => 'Instituto Sol']);
        $luna = Institution::factory()->create(['name' => 'Instituto Luna']);
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'DelSol'], ['institution_id' => $sol->id]);
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => 'DeLuna'], ['institution_id' => $luna->id]);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio', ['institucion' => $sol->id]))
            ->assertSee('DelSol')->assertDontSee('DeLuna');
    }

    public function test_un_filtro_invalido_se_rechaza(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.inscripciones.estudio', ['estado' => 'borrador']))->assertSessionHasErrors('estado');
        $this->actingAs($admin)->get(route('admin.inscripciones.estudio', ['institucion' => 'x']))->assertSessionHasErrors('institucion');
        $this->actingAs($admin)->get(route('admin.inscripciones.estudio', ['buscar' => str_repeat('a', 101)]))->assertSessionHasErrors('buscar');
    }

    public function test_un_texto_con_html_se_muestra_escapado(): void
    {
        $this->inscribir('study', ScholarshipStatus::EnRevision, ['last_name' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin())->get(route('admin.inscripciones.estudio'))
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
