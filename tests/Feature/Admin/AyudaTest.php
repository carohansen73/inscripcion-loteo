<?php

namespace Tests\Feature\Admin;

use App\Enums\UserPermission;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La pantalla Ayuda (`/admin/ayuda`): el manual para quienes administran, dentro del panel. La ve todo el que entra al
 * panel y cada sección aparece solo si la persona tiene el permiso de esa pantalla.
 */
class AyudaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    public function test_sin_sesion_va_al_login_y_un_alumno_no_entra(): void
    {
        $this->get(route('admin.ayuda'))->assertRedirect(route('login'));

        $alumno = User::factory()->create();
        $alumno->assignRole('member');
        $this->actingAs($alumno)->get(route('admin.ayuda'))->assertForbidden();
    }

    public function test_un_administrador_comun_ve_lo_suyo_y_no_lo_de_sistemas(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.ayuda'))
            ->assertOk()
            ->assertSee('Entrar y cuidar tu cuenta')
            ->assertSee('Revisar una inscripción')
            ->assertSee('Aprobar')
            ->assertSee('Decidir una beca')
            ->assertSee('Informes y descargas')
            ->assertSee('Instituciones')
            ->assertSee('Dudas frecuentes')
            // Lo que no tiene permiso, ni se menciona.
            ->assertDontSee('Cuenta de cobro')
            ->assertDontSee('Exportar cuentas')
            ->assertDontSee('Registrar administrador')
            ->assertDontSee('no puedo registrarme')
            ->assertDontSee('Convocatorias')
            ->assertDontSee('Requisitos de documentos')
            ->assertDontSee('Auditoría');
    }

    public function test_cada_permiso_suma_su_seccion(): void
    {
        $casos = [
            [UserPermission::VerCuentas, 'Ver y revisar la cuenta'],
            [UserPermission::ExportarCuentas, 'Exportar cuentas'],
            [UserPermission::GestionarConvocatorias, 'Dos convocatorias no pueden'],
            [UserPermission::GestionarRequisitos, 'Cambiar <strong>qué documentos se piden</strong>'],
            [UserPermission::GestionarPersonas, 'no puedo registrarme'],
            [UserPermission::VerAuditoria, 'no se puede modificar'],
            [UserPermission::VerBorradores, 'empezaron una inscripción y no la enviaron'],
        ];

        foreach ($casos as [$permiso, $texto]) {
            $admin = User::factory()->admin()->create();
            $this->actingAs($admin)->get(route('admin.ayuda'))->assertDontSee($texto, false);

            $admin->givePermissionTo($permiso->value);
            $this->actingAs($admin)->get(route('admin.ayuda'))->assertOk()->assertSee($texto, false);
        }
    }

    public function test_el_superadmin_ve_todo_incluido_usuarios(): void
    {
        $this->actingAs(User::factory()->superadmin()->create())->get(route('admin.ayuda'))
            ->assertOk()
            ->assertSee('Registrar administrador')
            ->assertSee('Reenviar enlace')
            ->assertSee('no puedo registrarme')
            ->assertSee('Exportar cuentas')
            ->assertSee('Auditoría');
    }

    public function test_el_menu_tiene_el_enlace_a_la_ayuda_para_todo_administrador(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.ayuda'), false);
    }

    public function test_el_mail_de_contacto_sale_de_la_configuracion(): void
    {
        config(['becas.mails.contacto' => 'oficina@example.test']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.ayuda'))->assertSee('oficina@example.test');
    }
}
