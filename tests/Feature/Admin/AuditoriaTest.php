<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\InscriptionEventType;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\User;
use App\Services\AuditoriaService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

/**
 * La auditoría: cada cambio importante queda en la tabla `audit_logs` y se consulta en `/admin/auditoria`.
 */
class AuditoriaTest extends TestCase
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

    private function persona(string $email, string $nombre, string $apellido, string $dni = '30111222'): User
    {
        $usuario = User::factory()->withDni($dni)->create(['email' => $email]);
        $usuario->person->update(['first_name' => $nombre, 'last_name' => $apellido]);

        return $usuario;
    }

    private function servicio(): AuditoriaService
    {
        return app(AuditoriaService::class);
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.auditoria.index'))->assertRedirect(route('login'));
    }

    public function test_un_admin_comun_y_un_alumno_no_entran(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.auditoria.index'))->assertForbidden();
        $this->actingAs(User::factory()->create()->assignRole(UserRole::Member))->get(route('admin.auditoria.index'))->assertForbidden();
    }

    public function test_entran_el_superadmin_y_un_admin_con_el_permiso(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::VerAuditoria->value);

        $this->actingAs($this->superadmin())->get(route('admin.auditoria.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.auditoria.index'))->assertOk();
    }

    public function test_el_permiso_se_puede_dar_suelto_a_un_admin_desde_la_pantalla_de_permisos(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertContains(UserPermission::VerAuditoria, UserPermission::asignables());

        $this->actingAs($this->superadmin())
            ->put(route('admin.usuarios.permisos.guardar', $admin), ['permisos' => [UserPermission::VerAuditoria->value]])
            ->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->can(UserPermission::VerAuditoria->value));
    }

    public function test_el_menu_muestra_el_enlace_solo_a_quien_tiene_el_permiso(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.dashboard'))->assertSee(route('admin.auditoria.index'), false);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertDontSee(route('admin.auditoria.index'), false);
    }

    /* ------------------------------- Registro ------------------------------- */

    public function test_registrar_guarda_quien_que_sobre_quien_y_el_detalle(): void
    {
        $actor = $this->superadmin();
        $sujeto = $this->persona('ana@example.test', 'Ana', 'Alumna');

        $registro = $this->servicio()->registrar(AuditEvent::RolCambiado, $actor, $sujeto, ['rol_anterior' => 'member', 'rol_nuevo' => 'admin']);

        $this->assertSame($actor->id, $registro->actor_id);
        $this->assertSame(AuditEvent::RolCambiado, $registro->fresh()->event);
        $this->assertSame('user', $registro->subject_type, 'se guarda el nombre corto, no la clase');
        $this->assertSame($sujeto->id, $registro->subject_id);
        $this->assertEquals(['rol_anterior' => 'member', 'rol_nuevo' => 'admin'], $registro->fresh()->data);
        $this->assertNotNull($registro->created_at);
    }

    public function test_un_hecho_sin_sujeto_ni_detalle_se_guarda_igual(): void
    {
        $registro = $this->servicio()->registrar(AuditEvent::UsuarioHabilitado, null);

        $this->assertNull($registro->fresh()->actor_id);
        $this->assertNull($registro->fresh()->subject_type);
        $this->assertNull($registro->fresh()->data);
    }

    public function test_un_registro_no_se_modifica_ni_se_borra(): void
    {
        $registro = AuditLog::factory()->create();

        try {
            $registro->update(['event' => AuditEvent::RolCambiado]);
            $this->fail('No tendría que dejar modificarlo.');
        } catch (LogicException) {
            $this->assertSame(AuditEvent::InscripcionesExportadas, $registro->fresh()->event);
        }

        try {
            $registro->delete();
            $this->fail('No tendría que dejar borrarlo.');
        } catch (LogicException) {
            $this->assertDatabaseHas('audit_logs', ['id' => $registro->id]);
        }
    }

    /* -------------------- Lo que queda registrado en cada acción -------------------- */

    public function test_registrar_a_un_administrador_queda_asentado(): void
    {
        Notification::fake();
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->post(route('admin.usuarios.guardar'), [
            'nombre' => 'Laura', 'apellido' => 'Gómez', 'dni' => '30111222', 'email' => 'laura@tresarroyos.gov.ar', 'rol' => 'admin',
        ]);

        $registro = AuditLog::where('event', AuditEvent::UsuarioRegistrado->value)->firstOrFail();
        $this->assertSame($superadmin->id, $registro->actor_id);
        $this->assertSame(User::where('email', 'laura@tresarroyos.gov.ar')->value('id'), $registro->subject_id);
        $this->assertEquals(['rol' => 'admin'], $registro->data);
    }

    public function test_deshabilitar_y_habilitar_quedan_asentados(): void
    {
        $admin = User::factory()->admin()->create();
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->post(route('admin.usuarios.deshabilitar', $admin));
        $this->actingAs($superadmin)->post(route('admin.usuarios.habilitar', $admin));

        $this->assertSame(
            [AuditEvent::UsuarioDeshabilitado->value, AuditEvent::UsuarioHabilitado->value],
            AuditLog::orderBy('id')->pluck('event')->map(fn (AuditEvent $evento) => $evento->value)->all(),
        );
    }

    public function test_una_accion_que_se_rechaza_no_deja_registro(): void
    {
        $yo = $this->superadmin();

        $this->actingAs($yo)->patch(route('admin.usuarios.rol', $yo), ['rol' => 'member'])->assertSessionHas('error');
        $this->actingAs($yo)->post(route('admin.usuarios.deshabilitar', $yo))->assertSessionHas('error');

        $this->assertSame(0, AuditLog::count());
    }

    public function test_no_se_asienta_nada_si_el_cambio_no_cambia_nada(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin())->patch(route('admin.usuarios.rol', $admin), ['rol' => 'admin']);

        $this->assertSame(0, AuditLog::count());
    }

    /* ------------------------------- Pantalla ------------------------------- */

    public function test_lista_lo_mas_nuevo_primero_con_quien_y_que_hizo(): void
    {
        $actor = $this->persona('laura@example.test', 'Laura', 'Gómez');
        $sujeto = $this->persona('ana@example.test', 'Ana', 'Alumna', '40111222');
        $this->servicio()->registrar(AuditEvent::UsuarioDeshabilitado, $actor, $sujeto);
        $this->servicio()->registrar(AuditEvent::RolCambiado, $actor, $sujeto, ['rol_anterior' => 'member', 'rol_nuevo' => 'admin']);

        $this->actingAs($this->superadmin())->get(route('admin.auditoria.index'))
            ->assertOk()
            ->assertSeeInOrder(['Rol cambiado', 'Usuario deshabilitado'])
            ->assertSee('Laura Gómez')
            ->assertSee('laura@example.test')
            ->assertSee('Cambió el rol de Ana Alumna: Alumno → Administrador.')
            ->assertSee('Deshabilitó la cuenta de Ana Alumna.');
    }

    public function test_sin_registros_lo_dice(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.auditoria.index'))->assertSee('Todavía no hay registros.');
    }

    public function test_filtra_por_tipo_de_hecho(): void
    {
        $actor = $this->superadmin();
        $this->servicio()->registrar(AuditEvent::UsuarioDeshabilitado, $actor, $actor);
        $this->servicio()->registrar(AuditEvent::CuentasExportadas, $actor, null, ['filas' => 7]);

        $this->actingAs($actor)->get(route('admin.auditoria.index', ['evento' => 'cuentas_exportadas']))
            ->assertSee('Descargó 7 filas.')
            ->assertDontSee('Deshabilitó la cuenta');
    }

    public function test_filtra_por_quien_lo_hizo_por_email_o_por_nombre(): void
    {
        $laura = $this->persona('laura@example.test', 'Laura', 'Gómez');
        $marcos = $this->persona('marcos@example.test', 'Marcos', 'Pérez', '40111222');
        $this->servicio()->registrar(AuditEvent::CuentasExportadas, $laura, null, ['filas' => 3]);
        $this->servicio()->registrar(AuditEvent::CuentasExportadas, $marcos, null, ['filas' => 9]);
        $super = $this->superadmin();

        $this->actingAs($super)->get(route('admin.auditoria.index', ['buscar' => 'laura@']))
            ->assertSee('Descargó 3 filas.')->assertDontSee('Descargó 9 filas.');

        $this->actingAs($super)->get(route('admin.auditoria.index', ['buscar' => 'Pérez']))
            ->assertSee('Descargó 9 filas.')->assertDontSee('Descargó 3 filas.');
    }

    public function test_filtra_por_fechas(): void
    {
        $actor = $this->superadmin();
        AuditLog::factory()->create(['actor_id' => $actor->id, 'data' => ['filas' => 1], 'created_at' => '2026-12-01 10:00:00']);
        AuditLog::factory()->create(['actor_id' => $actor->id, 'data' => ['filas' => 2], 'created_at' => '2026-12-15 10:00:00']);
        AuditLog::factory()->create(['actor_id' => $actor->id, 'data' => ['filas' => 3], 'created_at' => '2026-12-30 10:00:00']);

        $this->actingAs($actor)->get(route('admin.auditoria.index', ['desde' => '2026-12-10', 'hasta' => '2026-12-20']))
            ->assertSee('Descargó 2 filas.')
            ->assertDontSee('Descargó 1 fila.')
            ->assertDontSee('Descargó 3 filas.');
    }

    public function test_el_dia_de_hasta_se_incluye_completo(): void
    {
        $actor = $this->superadmin();
        AuditLog::factory()->create(['actor_id' => $actor->id, 'data' => ['filas' => 5], 'created_at' => '2026-12-20 23:30:00']);

        $this->actingAs($actor)->get(route('admin.auditoria.index', ['hasta' => '2026-12-20']))->assertSee('Descargó 5 filas.');
    }

    public function test_rechaza_filtros_invalidos(): void
    {
        $actor = $this->superadmin();

        $this->actingAs($actor)->get(route('admin.auditoria.index', ['evento' => 'inventado']))->assertSessionHasErrors('evento');
        $this->actingAs($actor)->get(route('admin.auditoria.index', ['desde' => 'mañana']))->assertSessionHasErrors('desde');
        $this->actingAs($actor)->get(route('admin.auditoria.index', ['desde' => '2026-12-20', 'hasta' => '2026-12-01']))->assertSessionHasErrors('hasta');
    }

    public function test_pagina_de_a_25_y_conserva_los_filtros(): void
    {
        $actor = $this->superadmin();
        AuditLog::factory()->count(30)->create(['actor_id' => $actor->id, 'event' => AuditEvent::CuentasExportadas, 'data' => ['filas' => 4]]);

        $this->actingAs($actor)->get(route('admin.auditoria.index', ['evento' => 'cuentas_exportadas']))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('evento=cuentas_exportadas', false);
    }

    /* ------------------------- Cómo se explica cada hecho ------------------------- */

    public function test_explica_en_palabras_cada_hecho(): void
    {
        $actor = $this->superadmin();
        $ana = $this->persona('ana@example.test', 'Ana', 'Alumna');
        $call = Call::factory()->create(['name' => 'Becas 2031']);
        $servicio = $this->servicio();

        $casos = [
            [AuditEvent::UsuarioRegistrado, $ana, ['rol' => 'admin'], 'Registró a Ana Alumna como Administrador.'],
            [AuditEvent::UsuarioHabilitado, $ana, [], 'Habilitó la cuenta de Ana Alumna.'],
            [AuditEvent::PermisosCambiados, $ana, ['permisos_anteriores' => ['ver_cuentas'], 'permisos_nuevos' => ['exportar_cuentas']], 'Cambió los permisos extra de Ana Alumna. Se dieron: exportar las cuentas de cobro. Se sacaron: ver y revisar las cuentas de cobro.'],
            [AuditEvent::ConvocatoriaCreada, $call, ['anio' => 2031, 'despues' => ['closes_at' => '2032-03-15 23:59']], 'Creó la convocatoria Becas 2031. Cierre: 15/03/2032 23:59'],
            [AuditEvent::ConvocatoriaModificada, $call, ['antes' => ['name' => 'Becas 2031', 'closes_at' => '2032-03-15 23:59', 'follow_up_opens_at' => null], 'despues' => ['name' => 'Becas 2031', 'closes_at' => '2032-04-30 23:59', 'follow_up_opens_at' => '2032-07-01 00:00']], 'Cierre: 15/03/2032 23:59 → 30/04/2032 23:59 · Apertura del seguimiento: sin fecha → 01/07/2032 00:00'],
            [AuditEvent::InscripcionesExportadas, null, ['filas' => 1, 'beca' => 'study', 'estado' => 'aprobada', 'cuenta' => 'todas'], 'Descargó 1 fila (beca: study, estado: aprobada).'],
        ];

        foreach ($casos as [$evento, $sujeto, $datos, $esperado]) {
            $registro = $servicio->registrar($evento, $actor, $sujeto, $datos);

            $this->assertStringContainsString($esperado, $servicio->describir($registro->fresh()), $evento->value);
        }
    }

    public function test_si_el_sujeto_ya_no_existe_muestra_un_guion(): void
    {
        $registro = AuditLog::factory()->create(['event' => AuditEvent::UsuarioHabilitado, 'subject_type' => 'user', 'subject_id' => 999999]);

        $this->assertSame('Habilitó la cuenta de —.', $this->servicio()->describir($registro));
    }

    /* ------------------------------- Convocatorias ------------------------------- */

    public function test_el_listado_de_convocatorias_muestra_quien_la_modifico_por_ultima_vez(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->person->update(['first_name' => 'Marta', 'last_name' => 'Fechas']);
        $admin->givePermissionTo(UserPermission::GestionarConvocatorias->value);
        $call = Call::factory()->create(['year' => 2031, 'name' => 'Becas 2031']);

        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.index'))->assertSee('Sin registro');

        $this->actingAs($admin)->put(route('admin.convocatorias.actualizar', $call), [
            'name' => 'Becas 2031 (ampliada)',
            'opens_at' => $call->opens_at->format('Y-m-d\TH:i'),
            'closes_at' => $call->closes_at->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->superadmin())->get(route('admin.convocatorias.index'))
            ->assertSee('Marta Fechas')
            ->assertDontSee('Sin registro');
    }

    /* ------------------------- Historial de inscripciones ------------------------- */

    private function eventoDeInscripcion(InscriptionEventType $tipo, string $emailDeQuien, string $mensaje, ?Inscription $inscripcion = null): InscriptionEvent
    {
        $actor = User::factory()->admin()->create(['email' => $emailDeQuien]);

        return InscriptionEvent::factory()->create([
            'inscription_id' => ($inscripcion ?? Inscription::factory()->create())->id,
            'type' => $tipo,
            'message' => $mensaje,
            'actor_id' => $actor->id,
        ]);
    }

    public function test_el_historial_de_inscripciones_lo_ven_el_superadmin_y_un_admin_con_el_permiso(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.auditoria.inscripciones'))->assertForbidden();
        $this->actingAs(User::factory()->create()->assignRole(UserRole::Member))->get(route('admin.auditoria.inscripciones'))->assertForbidden();

        $admin->givePermissionTo(UserPermission::VerAuditoria->value);
        $this->actingAs($admin->fresh())->get(route('admin.auditoria.inscripciones'))->assertOk();
        $this->actingAs($this->superadmin())->get(route('admin.auditoria.inscripciones'))->assertOk();
    }

    public function test_sin_sesion_el_historial_de_inscripciones_va_al_login(): void
    {
        $this->get(route('admin.auditoria.inscripciones'))->assertRedirect(route('login'));
    }

    public function test_el_historial_de_inscripciones_muestra_quien_que_y_sobre_cual(): void
    {
        $inscripcion = Inscription::factory()->create(['reference' => 'BEC-2026-000123']);
        $this->eventoDeInscripcion(InscriptionEventType::DocumentoRevisado, 'revisora@example.test', 'Rechazó el DNI: falta el dorso', $inscripcion);

        $this->actingAs($this->superadmin())->get(route('admin.auditoria.inscripciones'))
            ->assertOk()
            ->assertSee('revisora@example.test')
            ->assertSee('Documento revisado')
            ->assertSee('Rechazó el DNI: falta el dorso')
            ->assertSee('BEC-2026-000123')
            ->assertSee(route('admin.inscripciones.ver', $inscripcion), false)
            ->assertSee('Cambios en el panel');
    }

    public function test_las_dos_pestanas_se_enlazan_entre_si(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.auditoria.index'))
            ->assertSee(route('admin.auditoria.inscripciones'), false)
            ->assertSee('Historial de inscripciones');
    }

    public function test_el_historial_de_inscripciones_sin_registros_lo_dice(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.auditoria.inscripciones'))->assertSee('Todavía no hay registros.');
    }

    public function test_el_historial_de_inscripciones_filtra_por_tipo_quien_e_inscripcion(): void
    {
        $uno = Inscription::factory()->create(['reference' => 'BEC-2026-000111']);
        $dos = Inscription::factory()->create(['reference' => 'BEC-2026-000222']);
        $this->eventoDeInscripcion(InscriptionEventType::DocumentoRevisado, 'ana@example.test', 'Aprobó el DNI', $uno);
        $this->eventoDeInscripcion(InscriptionEventType::CuentaConsultada, 'beto@example.test', 'Miró la cuenta', $dos);
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->get(route('admin.auditoria.inscripciones', ['tipo' => 'cuenta_consultada']))
            ->assertSee('Miró la cuenta')->assertDontSee('Aprobó el DNI');

        $this->actingAs($superadmin)->get(route('admin.auditoria.inscripciones', ['buscar' => 'ana@']))
            ->assertSee('Aprobó el DNI')->assertDontSee('Miró la cuenta');

        $this->actingAs($superadmin)->get(route('admin.auditoria.inscripciones', ['inscripcion' => 'BEC-2026-000222']))
            ->assertSee('Miró la cuenta')->assertDontSee('Aprobó el DNI');
    }

    public function test_el_historial_de_inscripciones_se_busca_por_dni_del_alumno_y_por_fechas(): void
    {
        $alumno = User::factory()->withDni('30999888')->create();
        $inscripcion = Inscription::factory()->create(['applicant_person_id' => $alumno->person->id]);
        $this->eventoDeInscripcion(InscriptionEventType::BecaDecidida, 'ana@example.test', 'Aprobó la beca', $inscripcion);
        $this->eventoDeInscripcion(InscriptionEventType::BecaDecidida, 'beto@example.test', 'Rechazó otra beca');
        $superadmin = $this->superadmin();

        $this->actingAs($superadmin)->get(route('admin.auditoria.inscripciones', ['inscripcion' => '30999888']))
            ->assertSee('Aprobó la beca')->assertDontSee('Rechazó otra beca');

        $this->actingAs($superadmin)->get(route('admin.auditoria.inscripciones', ['desde' => now()->addDay()->toDateString()]))
            ->assertDontSee('Aprobó la beca');
        $this->actingAs($superadmin)->get(route('admin.auditoria.inscripciones', ['hasta' => now()->toDateString()]))
            ->assertSee('Aprobó la beca');
    }

    public function test_el_historial_de_inscripciones_rechaza_filtros_invalidos(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.auditoria.inscripciones', ['tipo' => 'inventado']))
            ->assertSessionHasErrors('tipo');
    }

    public function test_una_inscripcion_eliminada_igual_aparece_en_el_historial(): void
    {
        $inscripcion = Inscription::factory()->create(['reference' => 'BEC-2026-000999']);
        $this->eventoDeInscripcion(InscriptionEventType::InscripcionEliminada, 'ana@example.test', 'La borró', $inscripcion);
        $inscripcion->delete();

        $this->actingAs($this->superadmin())->get(route('admin.auditoria.inscripciones'))
            ->assertOk()
            ->assertSee('BEC-2026-000999')
            ->assertSee('La borró');
    }
}
