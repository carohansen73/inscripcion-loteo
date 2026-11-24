<?php

namespace Tests\Feature\Admin;

use App\Enums\AccountStatus;
use App\Enums\AuditEvent;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\PaymentAccount;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\LeeExcel;
use Tests\TestCase;

/**
 * El informe de inscripciones (Excel): una fila por inscripción enviada de la convocatoria actual, filtrable por beca
 * (Estudio, Transporte o las dos), estado y cuenta de cobro. Lo baja quien ve las inscripciones; no lleva CBU.
 */
class ExportacionDeInscripcionesTest extends TestCase
{
    use LeeExcel;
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
     * @param  array<string, ScholarshipStatus>  $becas  'study' y/o 'transport' => estado
     */
    private function inscripcion(string $dni, array $becas = ['study' => ScholarshipStatus::Aprobada], ?Call $convocatoria = null, string $nombre = 'Ana'): Inscription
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
            ]);
        }

        return $inscripcion;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function conCuenta(Inscription $inscripcion, array $atributos = []): Inscription
    {
        $cuenta = PaymentAccount::factory()->create(['person_id' => $inscripcion->applicant_person_id, ...$atributos]);
        $inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        return $inscripcion;
    }

    /**
     * @param  array<string, string>  $filtros
     * @return list<array<string, string>>
     */
    private function descargar(array $filtros = []): array
    {
        $respuesta = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.exportar-inscripciones.descargar', $filtros));
        $respuesta->assertOk();

        $respuesta->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        return $this->leerExcel($respuesta->streamedContent());
    }

    /**
     * @param  array<string, string>  $filtros
     * @return list<string> los DNI de las filas
     */
    private function dnis(array $filtros = []): array
    {
        $dnis = array_column($this->descargar($filtros), 'DNI');
        sort($dnis);

        return $dnis;
    }

    /* -------------------------------- Permiso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.exportar-inscripciones'))->assertRedirect(route('login'));
        $this->get(route('admin.exportar-inscripciones.descargar'))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede(): void
    {
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($alumno)->get(route('admin.exportar-inscripciones'))->assertForbidden();
        $this->actingAs($alumno)->get(route('admin.exportar-inscripciones.descargar'))->assertForbidden();
    }

    public function test_hace_falta_el_permiso_de_ver_inscripciones(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(UserPermission::AccederAlPanel->value);

        $this->actingAs($usuario)->get(route('admin.exportar-inscripciones.descargar'))->assertForbidden();

        $usuario->givePermissionTo(UserPermission::VerInscripciones->value);

        $this->actingAs($usuario->fresh())->get(route('admin.exportar-inscripciones.descargar'))->assertOk();
    }

    public function test_el_menu_tiene_el_enlace(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.exportar-inscripciones'))
            ->assertOk()
            ->assertSee('Exportar inscripciones');
    }

    /* -------------------------------- Qué entra ------------------------------- */

    public function test_sin_filtros_salen_todas_las_enviadas_en_cualquier_estado(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000002', ['study' => ScholarshipStatus::EnRevision]);
        $this->inscripcion('30000003', ['transport' => ScholarshipStatus::Rechazada]);
        $this->inscripcion('30000004', ['study' => ScholarshipStatus::Incompleta]);

        $this->assertSame(['30000001', '30000002', '30000003', '30000004'], $this->dnis());
    }

    public function test_no_salen_borradores_ni_retiradas_ni_otra_convocatoria(): void
    {
        $this->inscripcion('30000001');
        $this->inscripcion('30000002', ['study' => ScholarshipStatus::Borrador]);
        $this->inscripcion('30000003', ['study' => ScholarshipStatus::Retirada]);
        $this->inscripcion('30000004', convocatoria: Call::factory()->create(['year' => 2025]));

        $this->assertSame(['30000001'], $this->dnis());
    }

    public function test_las_aprobadas_salen_con_y_sin_cuenta(): void
    {
        $this->conCuenta($this->inscripcion('30000001'));
        $this->inscripcion('30000002');
        $this->conCuenta($this->inscripcion('30000003'), ['status' => AccountStatus::Rechazada->value]);
        $this->inscripcion('30000004', ['study' => ScholarshipStatus::Rechazada]);

        $this->assertSame(['30000001', '30000002', '30000003'], $this->dnis(['estado' => 'aprobada']));
    }

    public function test_una_inscripcion_con_dos_becas_es_una_sola_fila(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::Aprobada]);

        $this->assertCount(1, $this->descargar());
    }

    /* -------------------------------- Filtros --------------------------------- */

    public function test_filtra_por_beca_e_incluye_a_quien_pidio_las_dos(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000002', ['transport' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000003', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::EnRevision]);

        $this->assertSame(['30000001', '30000003'], $this->dnis(['beca' => 'study']));
        $this->assertSame(['30000002', '30000003'], $this->dnis(['beca' => 'transport']));
    }

    public function test_ambas_trae_solo_a_quienes_pidieron_las_dos(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000002', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::EnRevision]);

        $this->assertSame(['30000002'], $this->dnis(['beca' => 'ambas']));
    }

    public function test_el_estado_se_mira_en_la_beca_elegida(): void
    {
        // Estudio aprobada y Transporte en revisión.
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::EnRevision]);

        $this->assertSame(['30000001'], $this->dnis(['beca' => 'study', 'estado' => 'aprobada']));
        $this->assertSame([], $this->dnis(['beca' => 'transport', 'estado' => 'aprobada']));
        $this->assertSame(['30000001'], $this->dnis(['estado' => 'aprobada']), 'sin beca elegida alcanza con que alguna lo este');
        $this->assertSame([], $this->dnis(['beca' => 'ambas', 'estado' => 'aprobada']), 'con las dos, las dos tienen que estarlo');
    }

    public function test_filtra_por_cuenta(): void
    {
        $this->conCuenta($this->inscripcion('30000001'));
        $this->inscripcion('30000002');
        $this->conCuenta($this->inscripcion('30000003'), ['status' => AccountStatus::Rechazada->value]);
        $this->conCuenta($this->inscripcion('30000004'), ['status' => AccountStatus::Verificada->value]);

        $this->assertSame(['30000001', '30000004'], $this->dnis(['cuenta' => 'con']));
        $this->assertSame(['30000002', '30000003'], $this->dnis(['cuenta' => 'sin']));
    }

    public function test_un_filtro_invalido_se_rechaza(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.exportar-inscripciones.descargar', ['estado' => 'borrador']))
            ->assertSessionHasErrors('estado');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.exportar-inscripciones.descargar', ['beca' => 'otra']))
            ->assertSessionHasErrors('beca');
    }

    /* -------------------------------- Contenido ------------------------------- */

    public function test_las_columnas_traen_el_estado_de_cada_beca_y_de_la_cuenta_sin_cbu(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::EnRevision]);
        $this->conCuenta($this->inscripcion('30000002', ['transport' => ScholarshipStatus::Aprobada]), ['status' => AccountStatus::Verificada->value]);

        $filas = collect($this->descargar())->keyBy('DNI');

        $this->assertSame('BEC-2026-30000001', $filas['30000001']['Inscripción']);
        $this->assertSame('alumno30000001@example.test', $filas['30000001']['Email']);
        $this->assertSame('298330000001', $filas['30000001']['Teléfono']);
        $this->assertSame('Aprobada', $filas['30000001']['Beca de Estudio']);
        $this->assertSame('En revisión', $filas['30000001']['Beca de Transporte']);
        $this->assertSame('Sin cargar', $filas['30000001']['Cuenta de cobro']);
        $this->assertSame('', $filas['30000002']['Beca de Estudio'], 'vacio si no la pidio');
        $this->assertSame('Verificada', $filas['30000002']['Cuenta de cobro']);
        $this->assertArrayNotHasKey('CBU', $filas['30000001']);
    }

    public function test_el_excel_de_estudio_lleva_solo_lo_de_estudio(): void
    {
        $inscripcion = $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::EnRevision]);
        $inscripcion->forceFill(['career_year' => '2do año', 'establishment_city' => 'La Plata', 'ticket_price' => 1500])->save();

        $filas = $this->descargar(['beca' => 'study']);

        $this->assertSame('Aprobada', $filas[0]['Beca de Estudio']);
        $this->assertSame('2do año', $filas[0]['Año que cursa']);
        $this->assertSame('La Plata', $filas[0]['Ciudad donde estudia']);
        $this->assertArrayNotHasKey('Beca de Transporte', $filas[0]);
        $this->assertArrayNotHasKey('Valor del pasaje (por viaje)', $filas[0]);
    }

    public function test_el_excel_de_transporte_lleva_solo_lo_de_transporte(): void
    {
        $inscripcion = $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::EnRevision]);
        $inscripcion->forceFill(['career_year' => '2do año', 'establishment_city' => 'La Plata', 'ticket_price' => 1500])->save();

        $filas = $this->descargar(['beca' => 'transport']);

        $this->assertSame('En revisión', $filas[0]['Beca de Transporte']);
        $this->assertSame('1.500,00', $filas[0]['Valor del pasaje (por viaje)']);
        $this->assertArrayNotHasKey('Beca de Estudio', $filas[0]);
        $this->assertArrayNotHasKey('Año que cursa', $filas[0]);
        $this->assertArrayNotHasKey('Ciudad donde estudia', $filas[0]);
    }

    public function test_un_nombre_que_empieza_como_una_formula_queda_como_texto(): void
    {
        $this->inscripcion('30000001', nombre: '=SUMA(1;1)');

        $this->assertSame('=SUMA(1;1)', $this->descargar()[0]['Nombre']);
    }

    public function test_cada_descarga_queda_en_la_auditoria_sin_datos_del_alumno(): void
    {
        $this->inscripcion('30000001');

        $this->descargar(['estado' => 'aprobada']);

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::InscripcionesExportadas, $registro->event);
        $this->assertNotNull($registro->actor_id);
        $this->assertSame(1, $registro->data['filas']);
        $this->assertSame('aprobada', $registro->data['estado']);
        $this->assertStringNotContainsString('30000001', json_encode($registro->data));
    }

    public function test_la_pantalla_cuenta_las_filas_y_conserva_los_filtros(): void
    {
        $this->inscripcion('30000001');
        $this->inscripcion('30000002', ['study' => ScholarshipStatus::Rechazada]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.exportar-inscripciones', ['estado' => 'aprobada']))
            ->assertOk()
            ->assertSee('El archivo tendría 1 fila.')
            ->assertSee(route('admin.exportar-inscripciones.descargar', ['estado' => 'aprobada']), false);
    }
}
