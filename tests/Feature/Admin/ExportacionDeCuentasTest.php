<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\PaymentAccount;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Rules\Cbu;
use App\Rules\Cuil;
use App\Services\ExportacionCuentasService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La exportación (CSV) de las cuentas de cobro para el sistema de subsidios: una fila por inscripción aprobada con
 * su cuenta vigente, verificada o no; sin las rechazadas, sin las viejas y solo la convocatoria actual.
 */
class ExportacionDeCuentasTest extends TestCase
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
     * Una inscripción con una beca por cada estado indicado y, si se pide, una cuenta vigente a nombre del alumno.
     *
     * @param  array<string, ScholarshipStatus>  $becas
     * @param  array<string, mixed>  $atributosAlumno
     */
    private function inscripcion(string $dni, array $becas = ['study' => ScholarshipStatus::Aprobada], bool $conCuenta = true, ?Call $convocatoria = null, array $atributosAlumno = []): Inscription
    {
        $usuario = User::factory()->withDni($dni)->create();
        $usuario->person->update([
            'first_name' => 'Nombre'.$dni,
            'last_name' => 'Apellido'.$dni,
            'cuil' => Cuil::generate($dni),
            ...$atributosAlumno,
        ]);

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

        if ($conCuenta) {
            $this->darCuenta($inscripcion, $usuario->person);
        }

        return $inscripcion;
    }

    private function darCuenta(Inscription $inscripcion, Person $titular, ?PaymentAccount $cuenta = null): PaymentAccount
    {
        $cuenta ??= PaymentAccount::factory()->create(['person_id' => $titular->id]);
        $inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        return $cuenta;
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function superadmin(): User
    {
        return User::factory()->superadmin()->create();
    }

    private function exportador(): User
    {
        $usuario = $this->admin();
        $usuario->givePermissionTo(UserPermission::ExportarCuentas->value);

        return $usuario->fresh();
    }

    /**
     * Descarga el CSV y lo devuelve como filas con el título de cada columna como clave.
     *
     * @return list<array<string, string>>
     */
    private function descargar(array $filtros = [], ?User $usuario = null): array
    {
        $respuesta = $this->actingAs($usuario ?? $this->superadmin())->get(route('admin.exportar-cuentas.descargar', $filtros));
        $respuesta->assertOk();

        $contenido = $respuesta->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido, 'lleva la marca BOM para Excel');

        $lineas = array_values(array_filter(explode("\n", substr($contenido, 3)), fn ($linea) => $linea !== ''));
        $cabeceras = str_getcsv(array_shift($lineas), ';', '"', '');

        return array_map(fn ($linea) => array_combine($cabeceras, str_getcsv($linea, ';', '"', '')), $lineas);
    }

    /* -------------------------------- Permiso --------------------------------- */

    public function test_solo_el_superadmin_trae_el_permiso_por_defecto(): void
    {
        $this->assertFalse($this->admin()->can(UserPermission::ExportarCuentas->value));
        $this->assertTrue($this->superadmin()->can(UserPermission::ExportarCuentas->value));
    }

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get(route('admin.exportar-cuentas'))->assertRedirect(route('login'));
        $this->get(route('admin.exportar-cuentas.descargar'))->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede(): void
    {
        $alumno = User::factory()->create()->assignRole(UserRole::Member);

        $this->actingAs($alumno)->get(route('admin.exportar-cuentas'))->assertForbidden();
        $this->actingAs($alumno)->get(route('admin.exportar-cuentas.descargar'))->assertForbidden();
    }

    public function test_un_admin_sin_el_permiso_no_puede_ni_aunque_vea_cuentas(): void
    {
        $this->inscripcion('30000001');
        $admin = $this->admin();
        $admin->givePermissionTo([UserPermission::VerCuentas->value, UserPermission::VerInscripciones->value]);

        $this->actingAs($admin->fresh())->get(route('admin.exportar-cuentas'))->assertForbidden();
        $this->actingAs($admin->fresh())->get(route('admin.exportar-cuentas.descargar'))->assertForbidden();
    }

    public function test_dandole_el_permiso_a_un_admin_puede_descargar(): void
    {
        $this->inscripcion('30000001');

        $this->assertCount(1, $this->descargar(usuario: $this->exportador()));
    }

    public function test_el_menu_muestra_el_enlace_solo_a_quien_tiene_el_permiso(): void
    {
        $url = route('admin.exportar-cuentas');

        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->assertDontSee($url, false);
        $this->actingAs($this->exportador())->get(route('admin.dashboard'))->assertOk()->assertSee($url, false)->assertSee('Exportar cuentas');
    }

    public function test_la_pantalla_explica_en_un_modal_como_ver_el_cbu_completo_en_excel(): void
    {
        $this->actingAs($this->exportador())->get(route('admin.exportar-cuentas'))
            ->assertOk()
            ->assertSee('Cómo verlo completo')
            ->assertSee('Cómo ver el CBU completo en Excel')
            ->assertSee('ver-cbu-en-excel', false);
    }
    /* ------------------------------ El archivo ------------------------------ */

    public function test_el_archivo_trae_las_columnas_y_los_datos_de_la_cuenta(): void
    {
        $alumno = $this->inscripcion('30000001');
        $cuenta = $alumno->paymentAccount;

        $respuesta = $this->actingAs($this->superadmin())->get(route('admin.exportar-cuentas.descargar'));

        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringContainsString('attachment; filename=cuentas-de-cobro-'.$this->convocatoria->year.'-'.now()->format('Y-m-d').'.csv', $respuesta->headers->get('Content-Disposition'));

        $filas = $this->descargar();

        $this->assertSame(ExportacionCuentasService::CABECERAS, array_keys($filas[0]));
        $this->assertSame([
            'Inscripción' => 'BEC-2026-30000001',
            'DNI del alumno' => '30000001',
            'CUIL del alumno' => Cuil::generate('30000001'),
            'Apellido del alumno' => 'Apellido30000001',
            'Nombre del alumno' => 'Nombre30000001',
            'Becas aprobadas' => 'Beca de Estudio',
            'DNI del titular' => '30000001',
            'CUIL del titular' => Cuil::generate('30000001'),
            'Apellido del titular' => 'Apellido30000001',
            'Nombre del titular' => 'Nombre30000001',
            'Vínculo del titular' => 'Alumno',
            'CBU' => $cuenta->cbu,
            'Estado de la cuenta' => 'Sin verificar',
            'Cuenta cargada el' => $cuenta->created_at->format('d/m/Y'),
        ], $filas[0]);
    }

    public function test_el_cbu_sale_completo_con_22_digitos(): void
    {
        $this->inscripcion('30000001');

        $this->assertMatchesRegularExpression('/^\d{22}$/', $this->descargar()[0]['CBU']);
    }

    public function test_va_la_cuenta_sin_verificar_y_la_verificada(): void
    {
        $this->inscripcion('30000001');
        $verificada = $this->inscripcion('30000002');
        $this->darCuenta($verificada, $verificada->applicant, PaymentAccount::factory()->verificada()->create(['person_id' => $verificada->applicant_person_id]));

        $filas = collect($this->descargar())->keyBy('DNI del alumno');

        $this->assertSame('Sin verificar', $filas['30000001']['Estado de la cuenta']);
        $this->assertSame('Verificada', $filas['30000002']['Estado de la cuenta']);
    }

    public function test_no_van_las_rechazadas_ni_las_que_no_tienen_cuenta(): void
    {
        $this->inscripcion('30000001');

        $rechazada = $this->inscripcion('30000002', conCuenta: false);
        $this->darCuenta($rechazada, $rechazada->applicant, PaymentAccount::factory()->rechazada()->create(['person_id' => $rechazada->applicant_person_id]));

        $this->inscripcion('30000003', conCuenta: false);

        $this->assertSame(['30000001'], array_column($this->descargar(), 'DNI del alumno'));
    }

    public function test_solo_van_las_que_tienen_alguna_beca_aprobada(): void
    {
        $this->inscripcion('30000001');
        $this->inscripcion('30000002', ['study' => ScholarshipStatus::EnRevision]);
        $this->inscripcion('30000003', ['study' => ScholarshipStatus::Rechazada]);
        $this->inscripcion('30000004', ['study' => ScholarshipStatus::Borrador]);

        $this->assertSame(['30000001'], array_column($this->descargar(), 'DNI del alumno'));
    }

    public function test_solo_la_convocatoria_actual(): void
    {
        $anterior = Call::factory()->create(['year' => 2025, 'opens_at' => '2024-12-01', 'closes_at' => '2025-03-15']);
        $this->inscripcion('30000001');
        $this->inscripcion('30000002', convocatoria: $anterior);

        $this->assertSame(['30000001'], array_column($this->descargar(), 'DNI del alumno'));
    }

    public function test_una_inscripcion_con_dos_becas_aprobadas_es_una_sola_fila(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::Aprobada]);

        $filas = $this->descargar();

        $this->assertCount(1, $filas);
        $this->assertEqualsCanonicalizing(['Beca de Estudio', 'Beca de Transporte'], explode(', ', $filas[0]['Becas aprobadas']));
    }

    public function test_si_cambio_de_cuenta_solo_va_la_vigente(): void
    {
        $inscripcion = $this->inscripcion('30000001');
        $vieja = $inscripcion->paymentAccount;
        $nueva = PaymentAccount::factory()->create(['person_id' => $inscripcion->applicant_person_id, 'cbu' => Cbu::generar('0140999', '1111111111111')]);
        $inscripcion->forceFill(['payment_account_id' => $nueva->id])->save();

        $filas = $this->descargar();

        $this->assertCount(1, $filas);
        $this->assertSame($nueva->cbu, $filas[0]['CBU']);
        $this->assertNotSame($vieja->cbu, $filas[0]['CBU']);
    }

    public function test_los_datos_del_titular_son_los_de_la_madre_cuando_cobra_ella(): void
    {
        $inscripcion = $this->inscripcion('30000001', conCuenta: false);
        $madre = Person::factory()->complete()->create(['first_name' => 'Marta', 'last_name' => 'López', 'document_number' => '20123456', 'cuil' => Cuil::generate('20123456')]);
        HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'person_id' => $madre->id, 'relationship' => HouseholdRelationship::Madre]);
        $this->darCuenta($inscripcion, $madre);

        $fila = $this->descargar()[0];

        $this->assertSame('30000001', $fila['DNI del alumno']);
        $this->assertSame('20123456', $fila['DNI del titular']);
        $this->assertSame(Cuil::generate('20123456'), $fila['CUIL del titular']);
        $this->assertSame('López', $fila['Apellido del titular']);
        $this->assertSame('Marta', $fila['Nombre del titular']);
        $this->assertSame('Madre', $fila['Vínculo del titular']);
    }

    public function test_filtra_por_beca_aprobada(): void
    {
        $this->inscripcion('30000001', ['study' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000002', ['transport' => ScholarshipStatus::Aprobada]);
        $this->inscripcion('30000003', ['study' => ScholarshipStatus::Aprobada, 'transport' => ScholarshipStatus::Aprobada]);

        $this->assertEqualsCanonicalizing(['30000002', '30000003'], array_column($this->descargar(['beca' => 'transport']), 'DNI del alumno'));
        $this->assertEqualsCanonicalizing(['30000001', '30000003'], array_column($this->descargar(['beca' => 'study']), 'DNI del alumno'));
        $this->assertCount(3, $this->descargar());
    }

    public function test_un_filtro_invalido_se_rechaza(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.exportar-cuentas.descargar', ['beca' => 'otra']))
            ->assertSessionHasErrors('beca');
    }

    public function test_sin_cuentas_el_archivo_tiene_solo_los_titulos(): void
    {
        $this->assertSame([], $this->descargar());
    }

    public function test_un_nombre_que_empieza_como_una_formula_no_se_ejecuta_en_excel(): void
    {
        $this->inscripcion('30000001', atributosAlumno: ['first_name' => '=HYPERLINK("http://malo")', 'last_name' => '@SUMA(1)']);

        $fila = $this->descargar()[0];

        $this->assertSame('\'=HYPERLINK("http://malo")', $fila['Nombre del alumno']);
        $this->assertSame("'@SUMA(1)", $fila['Apellido del alumno']);
    }

    public function test_los_acentos_y_la_enie_salen_bien(): void
    {
        $this->inscripcion('30000001', atributosAlumno: ['first_name' => 'Peña', 'last_name' => 'Núñez']);

        $fila = $this->descargar()[0];

        $this->assertSame('Peña', $fila['Nombre del alumno']);
        $this->assertSame('Núñez', $fila['Apellido del alumno']);
    }

    /* ---------------------------- Auditoría y pantalla ---------------------------- */

    public function test_cada_descarga_queda_en_la_auditoria_sin_datos_del_alumno(): void
    {
        $this->inscripcion('30000001');
        $this->inscripcion('30000002');
        $admin = $this->superadmin();

        $this->descargar(usuario: $admin);

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::CuentasExportadas, $registro->event);
        $this->assertSame($admin->id, $registro->actor_id);
        $this->assertEquals(['filas' => 2, 'beca' => 'todas'], $registro->data);
        $this->assertStringNotContainsString('30000001', json_encode($registro->data));
    }

    public function test_la_pantalla_cuenta_las_filas_y_las_que_quedan_afuera_sin_mostrar_ningun_cbu(): void
    {
        $con = $this->inscripcion('30000001');
        $this->inscripcion('30000002', conCuenta: false);

        $this->actingAs($this->superadmin())->get(route('admin.exportar-cuentas'))
            ->assertOk()
            ->assertSee('El archivo tendría 1 fila.')
            ->assertSee('Quedan afuera 1 inscripción aprobada sin una cuenta que sirva')
            ->assertSee(route('admin.aprobadas-sin-cuenta'), false)
            ->assertSee(route('admin.exportar-cuentas.descargar'), false)
            ->assertDontSee($con->paymentAccount->cbu);
    }

    public function test_la_pantalla_sin_cuentas_lo_dice(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.exportar-cuentas'))
            ->assertOk()
            ->assertSee('No hay cuentas para exportar todavía.');
    }
}
