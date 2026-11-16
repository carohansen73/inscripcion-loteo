<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\Institution;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\GestionDeInstitucionesService;
use App\Services\InscriptionService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Instituciones del formulario de Estudios desde el panel: listar, agregar, editar, activar o desactivar, unificar
 * duplicadas y eliminar las que nadie usa. Todo administrador las gestiona.
 */
class InstitucionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function institucion(string $nombre, array $atributos = []): Institution
    {
        return Institution::factory()->create(['name' => $nombre, ...$atributos]);
    }

    private function conInscripciones(Institution $institucion, int $cantidad = 1): void
    {
        Inscription::factory()->count($cantidad)->create(['institution_id' => $institucion->id, 'call_id' => Call::factory()]);
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $i = $this->institucion('Instituto A');

        $this->get(route('admin.instituciones.index'))->assertRedirect(route('login'));
        $this->post(route('admin.instituciones.guardar'))->assertRedirect(route('login'));
        $this->delete(route('admin.instituciones.eliminar', $i))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_entra_a_ninguna_pantalla_ni_accion(): void
    {
        $alumno = User::factory()->create()->assignRole(UserRole::Member);
        $i = $this->institucion('Instituto A');
        $otra = $this->institucion('Instituto B');

        $this->actingAs($alumno)->get(route('admin.instituciones.index'))->assertForbidden();
        $this->actingAs($alumno)->get(route('admin.instituciones.nueva'))->assertForbidden();
        $this->actingAs($alumno)->post(route('admin.instituciones.guardar'), ['name' => 'Nueva'])->assertForbidden();
        $this->actingAs($alumno)->get(route('admin.instituciones.editar', $i))->assertForbidden();
        $this->actingAs($alumno)->put(route('admin.instituciones.actualizar', $i), ['name' => 'Otro'])->assertForbidden();
        $this->actingAs($alumno)->post(route('admin.instituciones.estado', $i))->assertForbidden();
        $this->actingAs($alumno)->get(route('admin.instituciones.unificar', $i))->assertForbidden();
        $this->actingAs($alumno)->post(route('admin.instituciones.unificar.guardar', $i), ['destino_id' => $otra->id])->assertForbidden();
        $this->actingAs($alumno)->delete(route('admin.instituciones.eliminar', $i))->assertForbidden();

        $this->assertDatabaseHas('institutions', ['id' => $i->id, 'name' => 'Instituto A']);
    }

    public function test_todo_administrador_la_gestiona_sin_permisos_extra(): void
    {
        $admin = $this->admin();

        $this->assertTrue($admin->can(UserPermission::GestionarInstituciones->value));
        $this->actingAs($admin)->get(route('admin.instituciones.index'))->assertOk();
        $this->assertTrue($this->admin()->getDirectPermissions()->isEmpty(), 'viene del rol, no es un permiso suelto');
    }

    public function test_el_superadmin_tambien_entra(): void
    {
        $this->actingAs(User::factory()->superadmin()->create())->get(route('admin.instituciones.index'))->assertOk();
    }

    public function test_un_administrador_al_que_se_le_saca_el_permiso_del_rol_no_entra(): void
    {
        $admin = $this->admin();
        Role::findByName(UserRole::Admin->value)->revokePermissionTo(UserPermission::GestionarInstituciones->value);
        $admin->forgetCachedPermissions();

        $this->actingAs($admin->fresh())->get(route('admin.instituciones.index'))->assertForbidden();
    }

    public function test_el_menu_muestra_el_enlace_a_los_administradores_y_no_a_un_alumno_con_acceso_al_panel(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertSee(route('admin.instituciones.index'), false);

        $soloPanel = User::factory()->create()->assignRole(UserRole::Member);
        $soloPanel->givePermissionTo(UserPermission::AccederAlPanel->value);
        $this->actingAs($soloPanel)->get(route('admin.dashboard'))->assertDontSee(route('admin.instituciones.index'), false);
    }

    /* -------------------------------- Listado -------------------------------- */

    public function test_lista_en_el_orden_del_desplegable_con_estado_e_inscripciones(): void
    {
        $segunda = $this->institucion('Segunda', ['sort' => 2]);
        $this->institucion('Primera', ['sort' => 1]);
        $this->institucion('Apagada', ['sort' => 3, 'is_active' => false]);
        $this->conInscripciones($segunda, 3);

        $this->actingAs($this->admin())->get(route('admin.instituciones.index'))
            ->assertOk()
            ->assertSeeInOrder(['Primera', 'Segunda', 'Apagada'])
            ->assertSee('Desactivada')
            ->assertSee('Activa');

        $this->assertSame(3, app(GestionDeInstitucionesService::class)->listar([])->firstWhere('name', 'Segunda')->inscriptions_count);
    }

    public function test_la_cantidad_de_inscripciones_incluye_las_dadas_de_baja(): void
    {
        $i = $this->institucion('Instituto A');
        $this->conInscripciones($i, 2);
        Inscription::first()->delete();

        $this->assertSame(2, app(GestionDeInstitucionesService::class)->listar([])->first()->inscriptions_count);
    }

    public function test_busca_por_nombre_y_filtra_por_estado(): void
    {
        $this->institucion('Universidad del Sur');
        $this->institucion('Instituto Belgrano');
        $this->institucion('Instituto Apagado', ['is_active' => false]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.instituciones.index', ['buscar' => 'Sur']))
            ->assertSee('Universidad del Sur')->assertDontSee('Belgrano');

        $this->actingAs($admin)->get(route('admin.instituciones.index', ['estado' => 'inactivas']))
            ->assertSee('Instituto Apagado')->assertDontSee('Belgrano');

        $this->actingAs($admin)->get(route('admin.instituciones.index', ['estado' => 'activas']))
            ->assertSee('Belgrano')->assertDontSee('Instituto Apagado');

        $this->actingAs($admin)->get(route('admin.instituciones.index', ['estado' => 'otra']))->assertSessionHasErrors('estado');
    }

    public function test_solo_ofrece_eliminar_las_que_nadie_usa(): void
    {
        $usada = $this->institucion('Usada');
        $libre = $this->institucion('Libre');
        $this->conInscripciones($usada);

        $html = $this->actingAs($this->admin())->get(route('admin.instituciones.index'))->assertOk()->getContent();

        // Un solo botón de eliminar (el de la libre). Se cuenta el método DELETE porque la dirección es prefijo de las de editar y unificar.
        $this->assertSame(1, substr_count($html, 'name="_method" value="DELETE"'));
        $this->assertStringContainsString('Eliminar<span class="sr-only"> Libre</span>', $html);
        $this->assertStringNotContainsString('Eliminar<span class="sr-only"> Usada</span>', $html);
        $this->assertNotNull($libre->id);
    }

    /* --------------------------------- Agregar --------------------------------- */

    public function test_agrega_una_institucion_activa_y_con_el_orden_indicado(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.instituciones.guardar'), ['name' => 'Instituto Nuevo', 'sort' => 5, 'is_active' => '1'])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('institutions', ['name' => 'Instituto Nuevo', 'sort' => 5, 'is_active' => true]);
    }

    public function test_sin_orden_va_al_final(): void
    {
        $this->institucion('Existente', ['sort' => 7]);

        $this->actingAs($this->admin())->post(route('admin.instituciones.guardar'), ['name' => 'Al final', 'sort' => '', 'is_active' => '1']);

        $this->assertSame(8, Institution::where('name', 'Al final')->value('sort'));
    }

    public function test_puede_agregarla_desactivada(): void
    {
        $this->actingAs($this->admin())->post(route('admin.instituciones.guardar'), ['name' => 'Todavía no', 'is_active' => '0']);

        $this->assertDatabaseHas('institutions', ['name' => 'Todavía no', 'is_active' => false]);
    }

    public function test_arregla_los_espacios_del_nombre(): void
    {
        $this->actingAs($this->admin())->post(route('admin.instituciones.guardar'), ['name' => "  Instituto   del \t Sur  "]);

        $this->assertDatabaseHas('institutions', ['name' => 'Instituto del Sur']);
    }

    public function test_el_nombre_no_se_repite_sin_distinguir_mayusculas_ni_tildes(): void
    {
        $this->institucion('Universidad Nacional del Sur');

        foreach (['universidad nacional del sur', 'UNIVERSIDAD NACIONAL DEL SUR', 'Universidád Nacional del Sur'] as $repetido) {
            $this->actingAs($this->admin())->post(route('admin.instituciones.guardar'), ['name' => $repetido])->assertSessionHasErrors('name');
        }

        $this->assertSame(1, Institution::count());
    }

    public function test_valida_los_datos(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.instituciones.guardar'), ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.instituciones.guardar'), ['name' => str_repeat('a', 256)])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.instituciones.guardar'), ['name' => 'X', 'sort' => 'primero'])->assertSessionHasErrors('sort');
        $this->actingAs($admin)->post(route('admin.instituciones.guardar'), ['name' => 'X', 'sort' => 70000])->assertSessionHasErrors('sort');
        $this->actingAs($admin)->post(route('admin.instituciones.guardar'), ['name' => 'X', 'sort' => -1])->assertSessionHasErrors('sort');

        $this->assertSame(0, Institution::count());
    }

    /* ---------------------------------- Editar ---------------------------------- */

    public function test_la_pantalla_de_editar_muestra_los_datos_y_avisa_si_la_usan(): void
    {
        $i = $this->institucion('Instituto A', ['sort' => 4]);
        $this->conInscripciones($i, 2);

        $this->actingAs($this->admin())->get(route('admin.instituciones.editar', $i))
            ->assertOk()
            ->assertSee('value="Instituto A"', false)
            ->assertSee('value="4"', false)
            ->assertSee('La tienen elegida')
            ->assertSee('2');
    }

    public function test_cambia_el_nombre_el_orden_y_si_esta_activa(): void
    {
        $i = $this->institucion('Instituto A', ['sort' => 1]);

        $this->actingAs($this->admin())
            ->put(route('admin.instituciones.actualizar', $i), ['name' => 'Instituto B', 'sort' => 9, 'is_active' => '0'])
            ->assertSessionHas('status');

        $i->refresh();
        $this->assertSame('Instituto B', $i->name);
        $this->assertSame(9, $i->sort);
        $this->assertFalse($i->is_active);
    }

    public function test_guardar_sin_cambiar_el_nombre_no_choca_consigo_misma(): void
    {
        $i = $this->institucion('Instituto A');

        $this->actingAs($this->admin())
            ->put(route('admin.instituciones.actualizar', $i), ['name' => 'Instituto A', 'sort' => 3, 'is_active' => '1'])
            ->assertSessionHasNoErrors();
    }

    public function test_no_se_le_puede_poner_el_nombre_de_otra(): void
    {
        $this->institucion('Instituto A');
        $b = $this->institucion('Instituto B');

        $this->actingAs($this->admin())->put(route('admin.instituciones.actualizar', $b), ['name' => 'INSTITUTO A'])->assertSessionHasErrors('name');

        $this->assertSame('Instituto B', $b->fresh()->name);
    }

    public function test_activa_y_desactiva_con_el_boton_rapido(): void
    {
        $i = $this->institucion('Instituto A');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.instituciones.estado', $i))->assertSessionHas('status');
        $this->assertFalse($i->fresh()->is_active);

        $this->actingAs($admin)->post(route('admin.instituciones.estado', $i))->assertSessionHas('status');
        $this->assertTrue($i->fresh()->is_active);
    }

    /* --------------------------------- Unificar --------------------------------- */

    public function test_unificar_pasa_todas_las_inscripciones_y_elimina_la_repetida(): void
    {
        $repetida = $this->institucion('UNS');
        $buena = $this->institucion('Universidad Nacional del Sur');
        $this->conInscripciones($repetida, 2);
        $this->conInscripciones($buena, 1);

        $this->actingAs($this->admin())
            ->post(route('admin.instituciones.unificar.guardar', $repetida), ['destino_id' => $buena->id])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('institutions', ['id' => $repetida->id]);
        $this->assertSame(3, Inscription::where('institution_id', $buena->id)->count());
    }

    public function test_unificar_tambien_pasa_las_inscripciones_dadas_de_baja(): void
    {
        $repetida = $this->institucion('UNS');
        $buena = $this->institucion('Universidad Nacional del Sur');
        $this->conInscripciones($repetida, 2);
        Inscription::where('institution_id', $repetida->id)->first()->delete();

        $this->actingAs($this->admin())->post(route('admin.instituciones.unificar.guardar', $repetida), ['destino_id' => $buena->id]);

        $this->assertDatabaseMissing('institutions', ['id' => $repetida->id]);
        $this->assertSame(2, Inscription::withTrashed()->where('institution_id', $buena->id)->count());
    }

    public function test_no_se_unifica_una_consigo_misma(): void
    {
        $i = $this->institucion('Instituto A');

        $this->actingAs($this->admin())
            ->post(route('admin.instituciones.unificar.guardar', $i), ['destino_id' => $i->id])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('institutions', ['id' => $i->id]);
    }

    public function test_no_se_unifica_con_una_desactivada(): void
    {
        $repetida = $this->institucion('UNS');
        $apagada = $this->institucion('Apagada', ['is_active' => false]);
        $this->conInscripciones($repetida);

        $this->actingAs($this->admin())
            ->post(route('admin.instituciones.unificar.guardar', $repetida), ['destino_id' => $apagada->id])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('institutions', ['id' => $repetida->id]);
        $this->assertSame(1, Inscription::where('institution_id', $repetida->id)->count());
    }

    public function test_exige_elegir_una_institucion_que_exista(): void
    {
        $i = $this->institucion('Instituto A');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.instituciones.unificar.guardar', $i), [])->assertSessionHasErrors('destino_id');
        $this->actingAs($admin)->post(route('admin.instituciones.unificar.guardar', $i), ['destino_id' => 99999])->assertSessionHasErrors('destino_id');
    }

    public function test_la_pantalla_de_unificar_ofrece_solo_las_otras_activas(): void
    {
        $i = $this->institucion('La repetida');
        $this->institucion('Otra activa');
        $this->institucion('Otra apagada', ['is_active' => false]);

        $this->actingAs($this->admin())->get(route('admin.instituciones.unificar', $i))
            ->assertOk()
            ->assertSee('Otra activa')
            ->assertDontSee('Otra apagada')
            ->assertDontSee('value="'.$i->id.'"', false);
    }

    /* --------------------------------- Eliminar --------------------------------- */

    public function test_elimina_una_que_nadie_usa(): void
    {
        $i = $this->institucion('Creada por error');

        $this->actingAs($this->admin())->delete(route('admin.instituciones.eliminar', $i))->assertSessionHas('status');

        $this->assertDatabaseMissing('institutions', ['id' => $i->id]);
    }

    public function test_no_elimina_una_que_tiene_inscripciones(): void
    {
        $i = $this->institucion('Usada');
        $this->conInscripciones($i);

        $this->actingAs($this->admin())->delete(route('admin.instituciones.eliminar', $i))->assertSessionHas('error');

        $this->assertDatabaseHas('institutions', ['id' => $i->id]);
    }

    public function test_tampoco_elimina_una_que_solo_tiene_inscripciones_dadas_de_baja(): void
    {
        $i = $this->institucion('Usada y dada de baja');
        $this->conInscripciones($i);
        Inscription::first()->delete();

        $this->actingAs($this->admin())->delete(route('admin.instituciones.eliminar', $i))->assertSessionHas('error');

        $this->assertDatabaseHas('institutions', ['id' => $i->id]);
    }

    /* ------------------------------- Auditoría ------------------------------- */

    public function test_agregar_editar_unificar_y_eliminar_quedan_en_la_auditoria(): void
    {
        $admin = $this->admin();
        $repetida = $this->institucion('UNS');
        $buena = $this->institucion('Universidad Nacional del Sur');
        $this->conInscripciones($repetida, 2);
        $libre = $this->institucion('Creada por error');

        $this->actingAs($admin)->post(route('admin.instituciones.guardar'), ['name' => 'Nueva']);
        $this->actingAs($admin)->put(route('admin.instituciones.actualizar', $buena), ['name' => 'U.N.S.', 'sort' => 4, 'is_active' => '1']);
        $this->actingAs($admin)->post(route('admin.instituciones.unificar.guardar', $repetida), ['destino_id' => $buena->id]);
        $this->actingAs($admin)->delete(route('admin.instituciones.eliminar', $libre));

        $this->assertEquals(
            [AuditEvent::InstitucionCreada, AuditEvent::InstitucionModificada, AuditEvent::InstitucionUnificada, AuditEvent::InstitucionEliminada],
            AuditLog::orderBy('id')->get()->pluck('event')->all(),
        );
        $this->assertSame($admin->id, AuditLog::first()->actor_id);

        $unificada = AuditLog::where('event', AuditEvent::InstitucionUnificada->value)->firstOrFail();
        $this->assertSame('UNS', $unificada->data['origen']);
        $this->assertSame(2, $unificada->data['inscripciones']);
        $this->assertSame($buena->id, $unificada->subject_id);
    }

    public function test_la_auditoria_lo_explica_en_palabras(): void
    {
        $admin = $this->admin();
        $repetida = $this->institucion('UNS');
        $buena = $this->institucion('Universidad Nacional del Sur');
        $this->conInscripciones($repetida, 2);

        $this->actingAs($admin)->put(route('admin.instituciones.actualizar', $buena), ['name' => 'U.N.S.', 'sort' => 4, 'is_active' => '0']);
        $this->actingAs($admin)->post(route('admin.instituciones.unificar.guardar', $repetida), ['destino_id' => $buena->id]);
        // (la unificación con una desactivada se rechaza: la de arriba la dejó desactivada)
        $this->assertSame(0, AuditLog::where('event', AuditEvent::InstitucionUnificada->value)->count());

        $this->actingAs($admin)->post(route('admin.instituciones.estado', $buena));
        $this->actingAs($admin)->post(route('admin.instituciones.unificar.guardar', $repetida), ['destino_id' => $buena->id]);

        $servicio = app(AuditoriaService::class);
        $frases = AuditLog::orderBy('id')->get()->map(fn (AuditLog $registro) => $servicio->describir($registro))->all();

        $this->assertStringContainsString('Modificó la institución U.N.S.. Nombre: «Universidad Nacional del Sur» → «U.N.S.» · Orden: 0 → 4', $frases[0]);
        $this->assertStringContainsString('Activa: sí → no', $frases[0]);
        $this->assertStringContainsString('Unificó la institución «UNS» con «U.N.S.»: pasaron 2 inscripciones.', $frases[2]);
    }

    public function test_un_cambio_que_no_cambia_nada_no_se_asienta(): void
    {
        $i = $this->institucion('Instituto A', ['sort' => 3]);

        $this->actingAs($this->admin())->put(route('admin.instituciones.actualizar', $i), ['name' => 'Instituto A', 'sort' => 3, 'is_active' => '1']);

        $this->assertSame(0, AuditLog::count());
    }

    public function test_los_registros_se_siguen_leyendo_aunque_la_institucion_ya_no_exista(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.instituciones.guardar'), ['name' => 'Instituto Efímero']);
        $creada = Institution::where('name', 'Instituto Efímero')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.instituciones.actualizar', $creada), ['name' => 'Instituto Efímero', 'sort' => 9, 'is_active' => '1']);
        $this->actingAs($admin)->delete(route('admin.instituciones.eliminar', $creada));

        $servicio = app(AuditoriaService::class);
        $frases = AuditLog::orderBy('id')->get()->map(fn (AuditLog $registro) => $servicio->describir($registro))->all();

        $this->assertSame('Agregó la institución Instituto Efímero.', $frases[0]);
        $this->assertStringContainsString('Modificó la institución Instituto Efímero.', $frases[1]);
        $this->assertSame('Eliminó la institución «Instituto Efímero».', $frases[2]);
    }

    /* ---------------------- Lo que ven los alumnos en Estudios ---------------------- */

    public function test_el_alumno_sigue_viendo_su_institucion_aunque_se_la_desactive(): void
    {
        Call::factory()->create();
        $alumno = User::factory()->withDni('30111222')->create();
        $alumno->assignRole(UserRole::Member);
        $elegida = $this->institucion('Instituto Elegida');
        $otra = $this->institucion('Instituto Otra');
        $apagada = $this->institucion('Instituto Apagado', ['is_active' => false]);
        app(InscriptionService::class)->enroll($alumno, Scholarship::factory()->study()->create());
        $alumno->person->inscriptions()->firstOrFail()->forceFill(['institution_id' => $elegida->id])->save();

        $this->actingAs($this->admin())->post(route('admin.instituciones.estado', $elegida));
        $this->assertFalse($elegida->fresh()->is_active);

        $this->actingAs($alumno)->get(route('inscripcion.estudios'))
            ->assertOk()
            ->assertSee('Instituto Elegida')
            ->assertSee('Instituto Otra')
            ->assertDontSee('Instituto Apagado');
    }

    public function test_el_alumno_puede_guardar_su_paso_con_la_institucion_desactivada_pero_no_con_otra_apagada(): void
    {
        Call::factory()->create();
        $alumno = User::factory()->withDni('30111222')->create();
        $alumno->assignRole(UserRole::Member);
        $elegida = $this->institucion('Instituto Elegida', ['is_active' => false]);
        $otraApagada = $this->institucion('Instituto Apagado', ['is_active' => false]);
        app(InscriptionService::class)->enroll($alumno, Scholarship::factory()->study()->create());
        $alumno->person->inscriptions()->firstOrFail()->forceFill(['institution_id' => $elegida->id])->save();

        $cuerpo = ['career' => 'Historia', 'career_year' => '2do', 'establishment_city' => 'Tres Arroyos', 'institution_other' => ''];

        $this->actingAs($alumno)->putJson('/api/inscription/studies', $cuerpo + ['institution_id' => (string) $elegida->id])->assertOk();
        $this->actingAs($alumno)->putJson('/api/inscription/studies', $cuerpo + ['institution_id' => (string) $otraApagada->id])->assertUnprocessable();
    }
}
