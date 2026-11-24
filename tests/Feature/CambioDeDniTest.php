<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Enums\UserPermission;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use App\Models\User;
use App\Rules\Cuil;
use App\Services\AuditoriaService;
use App\Services\CambioDeDniService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Corregir un DNI mal escrito: la propia persona desde su perfil (mientras no haya enviado una inscripción) y la
 * administración desde Personas (siempre). Reglas en `CambioDeDniService`.
 */
class CambioDeDniTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    /** Un alumno con el DNI mal escrito y el CUIL ya cargado. */
    private function alumno(string $dni = '30111222'): User
    {
        $alumno = User::factory()->withDni($dni)->create();
        $alumno->assignRole('member');
        $alumno->person->update(['first_name' => 'Ana', 'last_name' => 'Pérez', 'cuil' => '20301112225']);

        return $alumno;
    }

    private function inscripcionDe(Person $alumno, bool $enviada): Inscription
    {
        return Inscription::factory()->create([
            'call_id' => Call::factory()->create()->id,
            'applicant_person_id' => $alumno->id,
            'reference' => $enviada ? 'BEC-2026-000999' : null,
            'submitted_at' => $enviada ? now() : null,
        ]);
    }

    /* ---------------------------- La propia persona ---------------------------- */

    public function test_la_persona_corrige_su_dni_borra_el_cuil_y_conserva_sus_vinculos(): void
    {
        $alumno = $this->alumno();
        $inscripcion = $this->inscripcionDe($alumno->person, enviada: false);
        $madre = Person::factory()->create(['document_number' => '20111222']);
        HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'person_id' => $madre->id, 'relationship' => 'madre']);

        $this->actingAs($alumno)
            ->patch(route('profile.dni.update'), ['dni' => '30.111.223'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'dni-updated')
            ->assertSessionHasNoErrors();

        $persona = $alumno->person->fresh();
        $this->assertSame('30111223', $persona->document_number, 'se guarda solo con números');
        $this->assertNull($persona->cuil, 'el CUIL lleva el DNI adentro: la persona lo vuelve a cargar en Tus datos');
        $this->assertSame($persona->id, $inscripcion->fresh()->applicant_person_id);
        $this->assertSame($madre->id, $inscripcion->householdMembers()->firstOrFail()->person_id, 'los vínculos son por id');
    }

    public function test_el_cambio_queda_en_la_auditoria_sin_los_numeros(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($alumno)->patch(route('profile.dni.update'), ['dni' => '30111223']);

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::DniCambiado, $registro->event);
        $this->assertSame($alumno->id, $registro->actor_id);
        $this->assertSame(['por' => 'la propia persona', 'cuil' => 'borrado'], $registro->data);
        $this->assertStringNotContainsString('30111223', json_encode($registro->data));
        $this->assertStringContainsString('cambió su propio DNI', app(AuditoriaService::class)->describir($registro));
    }

    public function test_con_un_borrador_todavia_puede_cambiarlo(): void
    {
        $alumno = $this->alumno();
        $this->inscripcionDe($alumno->person, enviada: false);

        $this->actingAs($alumno)->patch(route('profile.dni.update'), ['dni' => '30111223'])->assertSessionHasNoErrors();

        $this->assertSame('30111223', $alumno->person->fresh()->document_number);
    }

    public function test_con_una_inscripcion_enviada_ya_no_puede(): void
    {
        $alumno = $this->alumno();
        $this->inscripcionDe($alumno->person, enviada: true);

        $this->actingAs($alumno)
            ->patch(route('profile.dni.update'), ['dni' => '30111223'])
            ->assertSessionHasErrors('dni');

        $this->assertSame('30111222', $alumno->person->fresh()->document_number);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_tampoco_puede_si_figura_como_familiar_en_una_inscripcion_enviada(): void
    {
        $madre = $this->alumno('20111222');
        $hijo = User::factory()->withDni('45111222')->create();
        $inscripcion = $this->inscripcionDe($hijo->person, enviada: true);
        HouseholdMember::factory()->create(['inscription_id' => $inscripcion->id, 'person_id' => $madre->person->id, 'relationship' => 'madre']);

        $this->actingAs($madre)->patch(route('profile.dni.update'), ['dni' => '20111223'])->assertSessionHasErrors('dni');

        $this->assertSame('20111222', $madre->person->fresh()->document_number);
    }

    public function test_un_dni_que_ya_tiene_otra_persona_se_rechaza_sin_decir_que_existe(): void
    {
        $alumno = $this->alumno();
        Person::factory()->create(['document_number' => '20111222']); // por ejemplo, una madre que cargó otro alumno

        $respuesta = $this->actingAs($alumno)->patch(route('profile.dni.update'), ['dni' => '20111222']);

        $respuesta->assertSessionHasErrors('dni');
        $mensaje = session('errors')->first('dni');
        $this->assertStringContainsString('No pudimos usar ese DNI', $mensaje);
        $this->assertStringNotContainsStringIgnoringCase('ya hay', $mensaje);
        $this->assertStringNotContainsStringIgnoringCase('existe', $mensaje);
        $this->assertSame('30111222', $alumno->person->fresh()->document_number);
        $this->assertNotNull($alumno->person->fresh()->cuil, 'si no cambió, el CUIL queda');
    }

    public function test_el_dni_tiene_que_tener_7_u_8_numeros_y_no_puede_ser_el_mismo(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($alumno)->patch(route('profile.dni.update'), ['dni' => '123'])->assertSessionHasErrors('dni');
        $this->actingAs($alumno)->patch(route('profile.dni.update'), ['dni' => 'abcdefgh'])->assertSessionHasErrors('dni');
        $this->actingAs($alumno)->patch(route('profile.dni.update'), ['dni' => ''])->assertSessionHasErrors('dni');
        $this->actingAs($alumno)->patch(route('profile.dni.update'), ['dni' => '30111222'])->assertSessionHasErrors('dni');

        $this->assertSame('30111222', $alumno->person->fresh()->document_number);
    }

    public function test_hay_que_estar_conectado_y_con_el_email_verificado(): void
    {
        $this->patch(route('profile.dni.update'), ['dni' => '30111223'])->assertRedirect(route('login'));

        $sinVerificar = User::factory()->unverified()->withDni('30111222')->create();
        $this->actingAs($sinVerificar)->patch(route('profile.dni.update'), ['dni' => '30111223'])->assertRedirect(route('verification.notice'));

        $this->assertSame('30111222', $sinVerificar->person->fresh()->document_number);
    }

    public function test_el_perfil_muestra_el_formulario_solo_si_todavia_puede_cambiarlo(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($alumno)->get(route('profile.edit'))
            ->assertSee('Guardar DNI')
            ->assertSee(route('profile.dni.update'), false);

        $this->inscripcionDe($alumno->person, enviada: true);

        $this->actingAs($alumno)->get(route('profile.edit'))
            ->assertDontSee('Guardar DNI')
            ->assertSee('Ya enviaste una inscripción');
    }

    public function test_puede_cambiarlo_hasta_que_envia_una_inscripcion(): void
    {
        $alumno = $this->alumno();

        $this->assertTrue(app(CambioDeDniService::class)->puedeCambiarElPropio($alumno));

        $this->inscripcionDe($alumno->person, enviada: true);

        $this->assertFalse(app(CambioDeDniService::class)->puedeCambiarElPropio($alumno->fresh()));
    }

    /* ----------------------------- La administración ----------------------------- */

    private function atiende(): User
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::GestionarPersonas->value);

        return $admin;
    }

    public function test_la_administracion_cambia_el_dni_aunque_tenga_cuenta_y_una_inscripcion_enviada(): void
    {
        $alumno = $this->alumno();
        $this->inscripcionDe($alumno->person, enviada: true);

        $this->actingAs($this->atiende())
            ->put(route('admin.personas.dni', $alumno->person), ['dni' => '30111223', 'cuil' => '20-30111223-9'])
            ->assertRedirect(route('admin.personas.ver', $alumno->person))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $persona = $alumno->person->fresh();
        $this->assertSame('30111223', $persona->document_number);
        $this->assertSame(Cuil::generate('30111223'), $persona->cuil, 'la administración escribe el CUIL nuevo, junto con el DNI');

        $registro = AuditLog::firstOrFail();
        $this->assertSame(AuditEvent::DniCambiado, $registro->event);
        $this->assertSame('la administración', $registro->data['por']);
        $this->assertSame('cambiado', $registro->data['cuil']);
        $this->assertStringNotContainsString('30111223', json_encode($registro->data));
        $this->assertStringContainsString('Cambió el DNI de la persona n.º '.$persona->id, app(AuditoriaService::class)->describir($registro));
    }

    public function test_el_cuil_que_escribe_la_administracion_tiene_que_coincidir_con_el_dni_nuevo(): void
    {
        $alumno = $this->alumno();

        // Un CUIL válido, pero de otro DNI (el viejo).
        $this->actingAs($this->atiende())
            ->from(route('admin.personas.ver', $alumno->person))
            ->put(route('admin.personas.dni', $alumno->person), ['dni' => '30111223', 'cuil' => '20301112225'])
            ->assertSessionHasErrors('cuil');

        // Un CUIL que no es válido.
        $this->actingAs($this->atiende())
            ->put(route('admin.personas.dni', $alumno->person), ['dni' => '30111223', 'cuil' => '20301112230'])
            ->assertSessionHasErrors('cuil');

        $this->assertSame('30111222', $alumno->person->fresh()->document_number, 'no se cambió nada');
        $this->assertSame('20301112225', $alumno->person->fresh()->cuil);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_si_la_persona_tenia_cuil_la_administracion_tiene_que_escribir_el_nuevo(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($this->atiende())
            ->put(route('admin.personas.dni', $alumno->person), ['dni' => '30111223'])
            ->assertSessionHasErrors('cuil');

        $this->assertSame('30111222', $alumno->person->fresh()->document_number);
    }

    public function test_si_la_persona_no_tenia_cuil_se_puede_dejar_vacio(): void
    {
        $alumno = $this->alumno();
        $alumno->person->update(['cuil' => null]);

        $this->actingAs($this->atiende())
            ->put(route('admin.personas.dni', $alumno->person), ['dni' => '30111223'])
            ->assertSessionHasNoErrors();

        $persona = $alumno->person->fresh();
        $this->assertSame('30111223', $persona->document_number);
        $this->assertNull($persona->cuil);
    }

    public function test_la_administracion_no_puede_repetir_un_dni_y_se_le_dice_cual_es_la_otra_persona(): void
    {
        $alumno = $this->alumno();
        $otra = Person::factory()->create(['document_number' => '20111222']);

        $this->actingAs($this->atiende())
            ->from(route('admin.personas.ver', $alumno->person))
            ->put(route('admin.personas.dni', $alumno->person), ['dni' => '20111222', 'cuil' => Cuil::generate('20111222')])
            ->assertSessionHas('error');

        $this->assertStringContainsString("n.º {$otra->id}", session('error'));
        $this->assertSame('30111222', $alumno->person->fresh()->document_number);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_sin_el_permiso_de_personas_no_se_puede_cambiar_el_dni_de_nadie(): void
    {
        $alumno = $this->alumno();

        $datos = ['dni' => '30111223', 'cuil' => Cuil::generate('30111223')];

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.personas.dni', $alumno->person), $datos)
            ->assertForbidden();
        $this->actingAs($alumno)
            ->put(route('admin.personas.dni', $alumno->person), $datos)
            ->assertForbidden();

        $this->assertSame('30111222', $alumno->person->fresh()->document_number);
    }

    public function test_el_dni_de_una_cuenta_de_administracion_lo_cambia_solo_un_superadmin(): void
    {
        $otroAdmin = User::factory()->admin()->withDni('30111222')->create();
        $datos = ['dni' => '30111223', 'cuil' => Cuil::generate('30111223')];
        $otroAdmin->person->update(['cuil' => null]);

        // Un administrador con permiso de personas no puede: ni ve el formulario ni lo acepta el servidor.
        $this->actingAs($this->atiende())->get(route('admin.personas.ver', $otroAdmin->person))
            ->assertOk()
            ->assertSee('su DNI solo lo cambia un superadmin')
            ->assertDontSee(route('admin.personas.dni', $otroAdmin->person), false);

        $this->actingAs($this->atiende())
            ->from(route('admin.personas.ver', $otroAdmin->person))
            ->put(route('admin.personas.dni', $otroAdmin->person), $datos)
            ->assertSessionHas('error');
        $this->assertSame('30111222', $otroAdmin->person->fresh()->document_number);

        // Un superadmin sí.
        $superadmin = User::factory()->superadmin()->create();
        $superadmin->givePermissionTo(UserPermission::GestionarPersonas->value);

        $this->actingAs($superadmin)->get(route('admin.personas.ver', $otroAdmin->person))
            ->assertSee(route('admin.personas.dni', $otroAdmin->person), false);
        $this->actingAs($superadmin)
            ->put(route('admin.personas.dni', $otroAdmin->person), $datos)
            ->assertSessionHasNoErrors();
        $this->assertSame('30111223', $otroAdmin->person->fresh()->document_number);
    }

    public function test_la_pantalla_de_la_persona_ofrece_corregir_el_dni(): void
    {
        $alumno = $this->alumno();

        $this->actingAs($this->atiende())->get(route('admin.personas.ver', $alumno->person))
            ->assertSee('Corregir el DNI')
            ->assertSee(route('admin.personas.dni', $alumno->person), false)
            ->assertSee('Escribí también el CUIL');
    }
}
