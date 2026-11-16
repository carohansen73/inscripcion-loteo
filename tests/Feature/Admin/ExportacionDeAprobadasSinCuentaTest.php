<?php

namespace Tests\Feature\Admin;

use App\Enums\AccountStatus;
use App\Enums\AuditEvent;
use App\Enums\ScholarshipStatus;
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
 * La exportación (Excel) de "aprobadas sin cuenta": las mismas inscripciones que muestra el listado, con los mismos
 * filtros, para reclamarles el CBU. La puede bajar quien ve las inscripciones y no lleva ningún CBU.
 */
class ExportacionDeAprobadasSinCuentaTest extends TestCase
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
     * @param  array<string, ScholarshipStatus>  $becas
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
                'decided_at' => $estado === ScholarshipStatus::Aprobada ? '2026-12-10 10:00:00' : null,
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
            ->get(route('admin.aprobadas-sin-cuenta.exportar', $filtros));
        $respuesta->assertOk();

        $respuesta->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        return $this->leerExcel($respuesta->streamedContent());
    }

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.aprobadas-sin-cuenta.exportar'))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede(): void
    {
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($alumno)->get(route('admin.aprobadas-sin-cuenta.exportar'))->assertForbidden();
    }

    public function test_un_admin_comun_puede_sin_permisos_de_cuentas(): void
    {
        $this->inscripcion('30000001');

        $this->assertCount(1, $this->descargar());
    }

    public function test_lleva_los_datos_para_reclamar_y_ningun_cbu(): void
    {
        $this->inscripcion('30000001');

        $filas = $this->descargar();

        $this->assertSame('30000001', $filas[0]['DNI']);
        $this->assertSame('Prueba', $filas[0]['Apellido']);
        $this->assertSame('alumno30000001@example.test', $filas[0]['Email']);
        $this->assertSame('298330000001', $filas[0]['Teléfono']);
        $this->assertSame('Sin cargar', $filas[0]['Cuenta']);
        $this->assertSame('10/12/2026', $filas[0]['Aprobada el']);
        $this->assertArrayNotHasKey('CBU', $filas[0]);
    }

    public function test_van_las_sin_cuenta_y_las_rechazadas_con_su_motivo(): void
    {
        $this->inscripcion('30000001');
        $this->conCuenta($this->inscripcion('30000002'), ['status' => AccountStatus::Rechazada->value, 'rejection_reason' => 'Imagen ilegible']);

        $filas = collect($this->descargar())->keyBy('DNI');

        $this->assertSame('Sin cargar', $filas['30000001']['Cuenta']);
        $this->assertSame('Rechazada', $filas['30000002']['Cuenta']);
        $this->assertSame('Imagen ilegible', $filas['30000002']['Motivo del rechazo']);
    }

    public function test_no_van_las_que_tienen_cuenta_ni_las_no_aprobadas_ni_otra_convocatoria(): void
    {
        $this->conCuenta($this->inscripcion('30000001'));
        $this->inscripcion('30000002', ['study' => ScholarshipStatus::EnRevision]);
        $this->inscripcion('30000003', convocatoria: Call::factory()->create(['year' => 2025]));
        $this->inscripcion('30000004');

        $filas = $this->descargar();

        $this->assertCount(1, $filas);
        $this->assertSame('30000004', $filas[0]['DNI']);
    }

    public function test_una_inscripcion_con_dos_becas_aprobadas_es_una_sola_fila(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::Aprobada]);

        $filas = $this->descargar();

        $this->assertCount(1, $filas);
        $this->assertStringContainsString(',', $filas[0]['Becas aprobadas']);
    }

    public function test_respeta_los_filtros_del_listado(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada], nombre: 'Lucía');
        $this->inscripcion('30000002', ['transport' => ScholarshipStatus::Aprobada], nombre: 'Marcos');

        $this->assertSame(['30000002'], array_column($this->descargar(['beca' => 'transport']), 'DNI'));
        $this->assertSame(['30000001'], array_column($this->descargar(['buscar' => 'Lucía']), 'DNI'));
    }

    public function test_un_nombre_que_empieza_como_una_formula_queda_como_texto(): void
    {
        $this->inscripcion('30000001', nombre: '=SUMA(1;1)');

        $this->assertSame('=SUMA(1;1)', $this->descargar()[0]['Nombre']);
    }

    public function test_cada_descarga_queda_en_la_auditoria_sin_datos_del_alumno(): void
    {
        $this->inscripcion('30000001');

        $this->descargar();

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::AprobadasSinCuentaExportadas, $registro->event);
        $this->assertNotNull($registro->actor_id);
        $this->assertSame(1, $registro->data['filas']);
        $this->assertStringNotContainsString('30000001', json_encode($registro->data));
    }

    public function test_el_listado_ofrece_el_boton_con_los_filtros(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.aprobadas-sin-cuenta', ['beca' => 'study']))
            ->assertOk()
            ->assertSee('Descargar Excel')
            ->assertSee(route('admin.aprobadas-sin-cuenta.exportar', ['beca' => 'study']), false);
    }
}
