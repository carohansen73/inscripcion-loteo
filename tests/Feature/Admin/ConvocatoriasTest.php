<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Convocatorias desde el panel del superadmin: listar, crear la del año nuevo y cambiar nombre y fechas.
 */
class ConvocatoriasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function superadmin(): User
    {
        return User::factory()->superadmin()->create();
    }

    /**
     * Datos válidos de una convocatoria (año 2031, lejos de las que crea la factory).
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'year' => 2031,
            'name' => 'Becas Municipales 2031',
            'opens_at' => '2031-12-01T00:00',
            'closes_at' => '2032-03-15T23:59',
            'follow_up_opens_at' => '2032-07-01T00:00',
            'follow_up_closes_at' => '2032-07-30T23:59',
        ];
    }

    private function convocatoria2031(): Call
    {
        return Call::create([
            'year' => 2031,
            'name' => 'Becas Municipales 2031',
            'opens_at' => '2031-12-01 00:00:00',
            'closes_at' => '2032-03-15 23:59:00',
            'follow_up_opens_at' => '2032-07-01 00:00:00',
            'follow_up_closes_at' => '2032-07-30 23:59:00',
        ]);
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $call = $this->convocatoria2031();

        $this->get(route('admin.convocatorias.index'))->assertRedirect(route('login'));
        $this->get(route('admin.convocatorias.nueva'))->assertRedirect(route('login'));
        $this->post(route('admin.convocatorias.guardar'))->assertRedirect(route('login'));
        $this->get(route('admin.convocatorias.editar', $call))->assertRedirect(route('login'));
        $this->put(route('admin.convocatorias.actualizar', $call))->assertRedirect(route('login'));
    }

    public function test_un_admin_y_un_alumno_no_entran_a_ninguna_pantalla_ni_accion(): void
    {
        $call = $this->convocatoria2031();

        foreach ([User::factory()->admin()->create(), User::factory()->create()->assignRole(UserRole::Member)] as $usuario) {
            $this->actingAs($usuario)->get(route('admin.convocatorias.index'))->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.convocatorias.nueva'))->assertForbidden();
            $this->actingAs($usuario)->post(route('admin.convocatorias.guardar'), $this->datos(['year' => 2040]))->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.convocatorias.editar', $call))->assertForbidden();
            $this->actingAs($usuario)->put(route('admin.convocatorias.actualizar', $call), $this->datos(['name' => 'Otro']))->assertForbidden();
        }

        $this->assertSame('Becas Municipales 2031', $call->fresh()->name);
        $this->assertDatabaseMissing('calls', ['year' => 2040]);
    }

    public function test_el_administrador_no_trae_el_permiso_por_defecto_pero_el_superadmin_se_lo_puede_dar(): void
    {
        $this->assertFalse(User::factory()->admin()->create()->can(UserPermission::GestionarConvocatorias->value));
        $this->assertContains(UserPermission::GestionarConvocatorias, UserPermission::asignables());

        $admin = User::factory()->admin()->create();
        $this->actingAs($this->superadmin())
            ->put(route('admin.usuarios.permisos.guardar', $admin), ['permisos' => [UserPermission::GestionarConvocatorias->value]])
            ->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->can(UserPermission::GestionarConvocatorias->value));
    }

    public function test_un_administrador_con_el_permiso_gestiona_las_convocatorias(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::GestionarConvocatorias->value);
        $call = $this->convocatoria2031();

        $this->actingAs($admin)->get(route('admin.convocatorias.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.convocatorias.guardar'), $this->datos(['year' => 2040, 'opens_at' => '2040-12-01T00:00', 'closes_at' => '2041-03-15T00:00', 'follow_up_opens_at' => '', 'follow_up_closes_at' => '']))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.convocatorias.actualizar', $call), $this->datos(['name' => 'Cambiada por un admin']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calls', ['year' => 2040]);
        $this->assertSame('Cambiada por un admin', $call->fresh()->name);
    }

    public function test_al_sacarle_el_permiso_deja_de_poder(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::GestionarConvocatorias->value);
        $this->actingAs($admin)->get(route('admin.convocatorias.index'))->assertOk();

        $this->actingAs($this->superadmin())->put(route('admin.usuarios.permisos.guardar', $admin));

        $this->actingAs($admin->fresh())->get(route('admin.convocatorias.index'))->assertForbidden();
    }

    public function test_el_superadmin_tambien_las_gestiona_porque_trae_todos_los_permisos(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.index'))->assertOk();
    }

    public function test_el_menu_muestra_el_enlace_solo_a_quien_tiene_el_permiso(): void
    {
        $conPermiso = User::factory()->admin()->create();
        $conPermiso->givePermissionTo(UserPermission::GestionarConvocatorias->value);

        $this->actingAs($conPermiso)->get(route('admin.dashboard'))->assertSee(route('admin.convocatorias.index'), false);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertDontSee(route('admin.convocatorias.index'), false);
    }

    public function test_la_pantalla_de_permisos_lo_ofrece_con_su_nombre(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin())->get(route('admin.usuarios.permisos', $admin))
            ->assertOk()
            ->assertSee('Gestionar las convocatorias')
            ->assertSee('value="gestionar_convocatorias"', false);
    }

    /* -------------------------------- Listado -------------------------------- */

    public function test_el_listado_muestra_el_estado_las_fechas_y_cual_ven_los_alumnos(): void
    {
        $cerrada = Call::factory()->closed()->create(['year' => 2024, 'name' => 'Becas 2024']);
        $abierta = Call::factory()->create(['year' => 2025, 'name' => 'Becas 2025']);
        $proxima = Call::factory()->notOpenYet()->create(['year' => 2026, 'name' => 'Becas 2026']);

        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.index'))
            ->assertOk()
            ->assertSeeInOrder(['Becas 2026', 'Becas 2025', 'Becas 2024'])
            ->assertSee('Abierta')
            ->assertSee('Próxima')
            ->assertSee('Cerrada')
            ->assertSee('La que ven los alumnos')
            ->assertSee($abierta->opens_at->format('d/m/Y H:i'));

        $this->assertSame('cerrada', $cerrada->estado());
        $this->assertSame('abierta', $abierta->estado());
        $this->assertSame('proxima', $proxima->estado());
    }

    public function test_el_listado_cuenta_las_inscripciones_de_cada_una(): void
    {
        $call = Call::factory()->create(['name' => 'Becas con inscriptos']);
        Inscription::factory()->count(2)->create(['call_id' => $call->id]);

        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.index'))
            ->assertOk()
            ->assertSeeInOrder(['Becas con inscriptos', '2']);
    }

    /* --------------------------------- Crear --------------------------------- */

    public function test_crea_una_convocatoria_nueva(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.convocatorias.guardar'), $this->datos())
            ->assertRedirect(route('admin.convocatorias.index'))
            ->assertSessionHas('status');

        $call = Call::where('year', 2031)->firstOrFail();
        $this->assertSame('Becas Municipales 2031', $call->name);
        $this->assertSame('2031-12-01 00:00', $call->opens_at->format('Y-m-d H:i'));
        $this->assertSame('2032-03-15 23:59', $call->closes_at->format('Y-m-d H:i'));
        $this->assertSame('2032-07-01 00:00', $call->follow_up_opens_at->format('Y-m-d H:i'));
    }

    public function test_el_seguimiento_es_opcional(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.convocatorias.guardar'), $this->datos(['follow_up_opens_at' => '', 'follow_up_closes_at' => '']))
            ->assertSessionHasNoErrors();

        $call = Call::where('year', 2031)->firstOrFail();
        $this->assertNull($call->follow_up_opens_at);
        $this->assertFalse($call->isFollowUpOpen());
    }

    public function test_la_pantalla_de_nueva_convocatoria_se_ve(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.nueva'))
            ->assertOk()
            ->assertSee('name="year"', false)
            ->assertSee('datetime-local', false);
    }

    /* ------------------------------- Validaciones ------------------------------- */

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function datosInvalidos(): array
    {
        return [
            'cierra antes de abrir' => [['opens_at' => '2031-12-01T00:00', 'closes_at' => '2031-11-01T00:00'], 'closes_at'],
            'cierra a la misma hora que abre' => [['opens_at' => '2031-12-01T00:00', 'closes_at' => '2031-12-01T00:00'], 'closes_at'],
            'el seguimiento abre antes del cierre' => [['follow_up_opens_at' => '2032-01-10T00:00'], 'follow_up_opens_at'],
            'el seguimiento cierra antes de abrir' => [['follow_up_opens_at' => '2032-07-30T00:00', 'follow_up_closes_at' => '2032-07-01T00:00'], 'follow_up_closes_at'],
            'seguimiento sin cierre' => [['follow_up_closes_at' => ''], 'follow_up_closes_at'],
            'seguimiento sin apertura' => [['follow_up_opens_at' => ''], 'follow_up_opens_at'],
            'sin nombre' => [['name' => ''], 'name'],
            'sin apertura' => [['opens_at' => ''], 'opens_at'],
            'fecha que no es fecha' => [['opens_at' => 'mañana'], 'opens_at'],
            'año que no es número' => [['year' => 'dos mil'], 'year'],
            'año muy viejo' => [['year' => 1999], 'year'],
            'año imposible' => [['year' => 2500], 'year'],
        ];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos(array $cambios, string $campo): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.convocatorias.guardar'), $this->datos($cambios))
            ->assertSessionHasErrors($campo);

        $this->assertDatabaseMissing('calls', ['year' => 2031]);
    }

    public function test_no_se_crean_dos_convocatorias_del_mismo_año(): void
    {
        $this->convocatoria2031();

        $this->actingAs($this->superadmin())
            ->post(route('admin.convocatorias.guardar'), $this->datos(['opens_at' => '2035-12-01T00:00', 'closes_at' => '2036-03-15T00:00', 'follow_up_opens_at' => '', 'follow_up_closes_at' => '']))
            ->assertSessionHasErrors('year');

        $this->assertSame(1, Call::where('year', 2031)->count());
    }

    public function test_no_se_pueden_pisar_dos_convocatorias(): void
    {
        $this->convocatoria2031();

        $this->actingAs($this->superadmin())
            ->post(route('admin.convocatorias.guardar'), $this->datos(['year' => 2032, 'name' => 'Otra', 'opens_at' => '2032-01-10T00:00', 'closes_at' => '2032-04-10T00:00']))
            ->assertSessionHasErrors('opens_at');

        $this->assertDatabaseMissing('calls', ['year' => 2032]);
    }

    public function test_el_aviso_de_que_se_pisan_dice_con_cual(): void
    {
        $this->convocatoria2031();

        $errores = $this->actingAs($this->superadmin())
            ->post(route('admin.convocatorias.guardar'), $this->datos(['year' => 2032, 'opens_at' => '2032-01-10T00:00', 'closes_at' => '2032-04-10T00:00']))
            ->assertSessionHasErrors('opens_at')
            ->getSession()->get('errors')->first('opens_at');

        $this->assertStringContainsString('Becas Municipales 2031', $errores);
        $this->assertStringContainsString('01/12/2031', $errores);
    }

    public function test_una_convocatoria_que_empieza_justo_cuando_termina_la_otra_no_se_pisa(): void
    {
        $this->convocatoria2031();

        $this->actingAs($this->superadmin())
            ->post(route('admin.convocatorias.guardar'), $this->datos([
                'year' => 2032, 'name' => 'Becas 2032',
                'opens_at' => '2032-03-15T23:59', 'closes_at' => '2032-06-15T00:00',
                'follow_up_opens_at' => '', 'follow_up_closes_at' => '',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calls', ['year' => 2032]);
    }

    /* --------------------------------- Editar --------------------------------- */

    public function test_la_pantalla_de_editar_muestra_las_fechas_y_el_año_fijo(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.editar', $call))
            ->assertOk()
            ->assertSee('value="2031-12-01T00:00"', false)
            ->assertSee('value="2032-03-15T23:59"', false)
            ->assertSee('value="2032-07-01T00:00"', false)
            ->assertSee('No se cambia.')
            ->assertDontSee('name="year"', false);
    }

    public function test_avisa_cuando_la_convocatoria_ya_tiene_inscripciones(): void
    {
        $call = $this->convocatoria2031();
        Inscription::factory()->create(['call_id' => $call->id]);

        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.editar', $call))
            ->assertSee('ya tiene')
            ->assertSee('adelantás el cierre');
    }

    public function test_no_avisa_si_no_tiene_inscripciones(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.editar', $call))
            ->assertDontSee('adelantás el cierre');
    }

    public function test_cambia_el_nombre_y_las_fechas(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())
            ->put(route('admin.convocatorias.actualizar', $call), $this->datos([
                'name' => 'Becas 2031 (ampliada)',
                'closes_at' => '2032-04-30T23:59',
                'follow_up_opens_at' => '2032-08-01T00:00',
                'follow_up_closes_at' => '2032-08-31T23:59',
            ]))
            ->assertRedirect(route('admin.convocatorias.index'))
            ->assertSessionHas('status');

        $call->refresh();
        $this->assertSame('Becas 2031 (ampliada)', $call->name);
        $this->assertSame('2032-04-30 23:59', $call->closes_at->format('Y-m-d H:i'));
        $this->assertSame('2032-08-01 00:00', $call->follow_up_opens_at->format('Y-m-d H:i'));
    }

    public function test_el_año_no_se_cambia_al_editar(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())->put(route('admin.convocatorias.actualizar', $call), $this->datos(['year' => 2099]));

        $this->assertSame(2031, $call->fresh()->year);
        $this->assertDatabaseMissing('calls', ['year' => 2099]);
    }

    public function test_puede_quitar_el_seguimiento(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())
            ->put(route('admin.convocatorias.actualizar', $call), $this->datos(['follow_up_opens_at' => '', 'follow_up_closes_at' => '']))
            ->assertSessionHasNoErrors();

        $this->assertNull($call->fresh()->follow_up_opens_at);
    }

    public function test_guardar_con_las_mismas_fechas_no_choca_consigo_misma(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())
            ->put(route('admin.convocatorias.actualizar', $call), $this->datos())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');
    }

    public function test_al_editar_tampoco_se_puede_pisar_otra_convocatoria(): void
    {
        $call = $this->convocatoria2031();
        Call::create(['year' => 2033, 'name' => 'Becas 2033', 'opens_at' => '2033-12-01 00:00:00', 'closes_at' => '2034-03-15 00:00:00']);

        $this->actingAs($this->superadmin())
            ->put(route('admin.convocatorias.actualizar', $call), $this->datos(['closes_at' => '2033-12-15T00:00', 'follow_up_opens_at' => '2033-12-20T00:00', 'follow_up_closes_at' => '2033-12-30T00:00']))
            ->assertSessionHasErrors('opens_at');

        $this->assertSame('2032-03-15 23:59', $call->fresh()->closes_at->format('Y-m-d H:i'));
    }

    public function test_el_seguimiento_no_puede_abrir_antes_del_cierre_al_editar(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())
            ->put(route('admin.convocatorias.actualizar', $call), $this->datos(['follow_up_opens_at' => '2031-12-20T00:00']))
            ->assertSessionHasErrors('follow_up_opens_at');
    }

    /* ----------------------------- Efecto en los alumnos ----------------------------- */

    public function test_extender_el_cierre_vuelve_a_abrir_la_inscripcion_para_los_alumnos(): void
    {
        Scholarship::factory()->study()->create();
        $cerrada = Call::factory()->closed()->create();
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($alumno)->post(route('inscripciones.store', 'study'))
            ->assertRedirect(route('panel'))
            ->assertSessionHas('error', 'La convocatoria no está abierta.');

        $this->actingAs($this->superadmin())->put(route('admin.convocatorias.actualizar', $cerrada), [
            'name' => $cerrada->name,
            'opens_at' => $cerrada->opens_at->format('Y-m-d\TH:i'),
            'closes_at' => now()->addMonth()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($alumno)->post(route('inscripciones.store', 'study'))
            ->assertRedirect(route('inscripcion.identidad'));
    }

    public function test_adelantar_el_cierre_cierra_la_inscripcion(): void
    {
        Scholarship::factory()->study()->create();
        $abierta = Call::factory()->create();
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($this->superadmin())->put(route('admin.convocatorias.actualizar', $abierta), [
            'name' => $abierta->name,
            'opens_at' => now()->subWeek()->format('Y-m-d\TH:i'),
            'closes_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($alumno)->post(route('inscripciones.store', 'study'))
            ->assertSessionHas('error', 'La convocatoria no está abierta.');
    }

    /* ---------------------------------- Registro ---------------------------------- */

    public function test_el_cambio_de_fechas_queda_en_la_auditoria_sin_datos_personales(): void
    {
        $call = $this->convocatoria2031();
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->put(route('admin.convocatorias.actualizar', $call), $this->datos(['closes_at' => '2032-04-30T23:59']));

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::ConvocatoriaModificada, $registro->event);
        $this->assertSame($superadmin->id, $registro->actor_id);
        $this->assertSame('call', $registro->subject_type);
        $this->assertSame($call->id, $registro->subject_id);
        $this->assertSame('2032-03-15 23:59', $registro->data['antes']['closes_at']);
        $this->assertSame('2032-04-30 23:59', $registro->data['despues']['closes_at']);
        $this->assertStringNotContainsString($superadmin->email, json_encode($registro->data));
    }

    public function test_si_no_cambia_nada_no_se_registra_y_si_cambia_solo_el_nombre_si(): void
    {
        $call = $this->convocatoria2031();

        $this->actingAs($this->superadmin())->put(route('admin.convocatorias.actualizar', $call), $this->datos());
        $this->assertSame(0, AuditLog::count());

        $this->actingAs($this->superadmin())->put(route('admin.convocatorias.actualizar', $call), $this->datos(['name' => 'Solo cambió el nombre']));
        $this->assertSame(1, AuditLog::count());
        $this->assertSame('Solo cambió el nombre', $call->fresh()->name);
    }

    public function test_crear_una_convocatoria_queda_en_la_auditoria(): void
    {
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->post(route('admin.convocatorias.guardar'), $this->datos());

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::ConvocatoriaCreada, $registro->event);
        $this->assertSame($superadmin->id, $registro->actor_id);
        $this->assertSame(2031, $registro->data['anio']);
        $this->assertSame(Call::where('year', 2031)->value('id'), $registro->subject_id);
    }
}
