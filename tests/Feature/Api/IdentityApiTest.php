<?php

namespace Tests\Feature\Api;

use App\Enums\MaritalStatus;
use App\Enums\ScholarshipStatus;
use App\Enums\Sex;
use App\Models\Call;
use App\Models\InscriptionScholarship;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Rules\Cuil;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API del paso "Identidad": GET /api/inscription/identity y PUT /api/inscription/identity.
 */
class IdentityApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscription/identity';

    private Call $call;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->call = Call::factory()->create();
        $this->user = User::factory()->withDni('30111222')->create();
    }

    /** El alumno pide la beca de Estudio (queda en borrador). */
    private function startInscription(?User $user = null): InscriptionScholarship
    {
        return app(InscriptionService::class)->enroll(
            $user ?? $this->user,
            Scholarship::firstWhere('code', 'study') ?? Scholarship::factory()->study()->create(),
        );
    }

    /**
     * Un cuerpo válido para guardar el paso.
     *
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'cuil' => '20-30111222-'.Cuil::checkDigit('2030111222'),
            'birth_date' => '2005-04-12',
            'sex' => 'F',
            'marital_status' => 'soltero',
            'phone' => '2983 123456',
            'street' => 'Belgrano',
            'street_number' => '123',
            'floor' => '',
            'apartment' => null,
            'city' => 'Tres Arroyos',
            'postal_code' => '7500',
            ...$overrides,
        ];
    }

    /* ------------------------------ Acceso ------------------------------ */

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->putJson(self::URL, $this->validData())->assertUnauthorized();
    }

    public function test_sin_inscripcion_responde_403(): void
    {
        $this->actingAs($this->user)->getJson(self::URL)->assertForbidden();
        $this->actingAs($this->user)->putJson(self::URL, $this->validData())->assertForbidden();

        $this->assertNull($this->user->person->fresh()->first_name);
    }

    public function test_con_la_convocatoria_cerrada_no_se_puede_completar_un_borrador(): void
    {
        $this->startInscription();
        $this->call->update(['opens_at' => now()->subMonths(3), 'closes_at' => now()->subDay()]);

        $this->actingAs($this->user)->getJson(self::URL)->assertForbidden();
        $this->actingAs($this->user)->putJson(self::URL, $this->validData())->assertForbidden();
    }

    public function test_una_inscripcion_incompleta_se_puede_corregir_con_la_convocatoria_cerrada(): void
    {
        $this->startInscription()->forceFill(['status' => ScholarshipStatus::Incompleta])->save();
        $this->call->update(['opens_at' => now()->subMonths(3), 'closes_at' => now()->subDay()]);

        $this->actingAs($this->user)->putJson(self::URL, $this->validData())->assertOk();
    }

    public function test_no_se_puede_editar_en_revision_ni_con_la_beca_retirada(): void
    {
        foreach ([ScholarshipStatus::EnRevision, ScholarshipStatus::Aprobada, ScholarshipStatus::Retirada] as $status) {
            $this->startInscription()->forceFill(['status' => $status])->save();

            $this->actingAs($this->user)->putJson(self::URL, $this->validData())->assertForbidden();
        }
    }

    public function test_exige_email_verificado(): void
    {
        $user = User::factory()->unverified()->create();
        $this->startInscription($user);

        $this->actingAs($user)->getJson(self::URL)->assertForbidden();
    }

    /* ------------------------------ GET ------------------------------ */

    public function test_devuelve_los_datos_para_precargar(): void
    {
        $this->startInscription();
        $this->user->person->update([
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'birth_date' => '2005-04-12',
            'sex' => Sex::Femenino,
            'marital_status' => MaritalStatus::Soltero,
            'city' => 'Tres Arroyos',
        ]);

        $this->actingAs($this->user)->getJson(self::URL)
            ->assertOk()
            ->assertExactJson(['data' => [
                'document_type' => 'DNI',
                'document_number' => '30111222',
                'email' => $this->user->email,
                'first_name' => 'Ana',
                'last_name' => 'Pérez',
                'cuil' => null,
                'birth_date' => '2005-04-12',
                'sex' => 'F',
                'marital_status' => 'soltero',
                'phone' => null,
                'street' => null,
                'street_number' => null,
                'floor' => null,
                'apartment' => null,
                'city' => 'Tres Arroyos',
                'postal_code' => null,
            ]]);
    }

    /* ------------------------------ PUT ------------------------------ */

    public function test_guarda_los_datos_normaliza_cuil_y_telefono_y_devuelve_lo_guardado(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->putJson(self::URL, $this->validData())
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Ana')
            ->assertJsonPath('data.cuil', '20'.'30111222'.Cuil::checkDigit('2030111222'))
            ->assertJsonPath('data.phone', '2983123456');

        $person = $this->user->person->fresh();
        $this->assertSame('Pérez', $person->last_name);
        $this->assertSame(Sex::Femenino, $person->sex);
        $this->assertSame(MaritalStatus::Soltero, $person->marital_status);
        $this->assertSame('2005-04-12', $person->birth_date->format('Y-m-d'));
        $this->assertNull($person->floor, 'Lo vacío se guarda como null');
    }

    public function test_guardar_dos_veces_actualiza_sin_duplicar(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->putJson(self::URL, $this->validData())->assertOk();
        $this->actingAs($this->user)->putJson(self::URL, $this->validData(['first_name' => 'Laura']))->assertOk();

        $this->assertSame(1, Person::where('document_number', '30111222')->count());
        $this->assertSame('Laura', $this->user->person->fresh()->first_name);
    }

    public function test_el_dni_y_el_email_no_se_pueden_cambiar_desde_este_paso(): void
    {
        $this->startInscription();
        $email = $this->user->email;

        $this->actingAs($this->user)->putJson(self::URL, $this->validData([
            'document_number' => '99999999',
            'email' => 'otro@example.com',
            'user_id' => 999,
        ]))->assertOk();

        $this->assertSame('30111222', $this->user->person->fresh()->document_number);
        $this->assertSame($email, $this->user->fresh()->email);
    }

    public function test_solo_modifica_a_la_persona_del_alumno_logueado(): void
    {
        $this->startInscription();
        $other = Person::factory()->complete()->create(['first_name' => 'Intacta']);

        $this->actingAs($this->user)->putJson(self::URL, $this->validData(['first_name' => 'Ana']))->assertOk();

        $this->assertSame('Intacta', $other->fresh()->first_name);
    }

    public function test_los_campos_obligatorios_responden_422_con_el_error_de_cada_campo(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->putJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name', 'last_name', 'cuil', 'birth_date', 'sex', 'marital_status',
                'phone', 'street', 'street_number', 'city',
            ])
            ->assertJsonMissingValidationErrors(['floor', 'apartment', 'postal_code']);
    }

    public function test_el_telefono_y_la_ciudad_son_obligatorios_en_cualquier_beca(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->putJson(self::URL, $this->validData(['phone' => '', 'city' => '']))
            ->assertJsonValidationErrors(['phone', 'city']);
    }

    public function test_valida_cuil_telefono_fecha_y_listas(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->putJson(self::URL, $this->validData([
            'cuil' => '20-30111222-'.((Cuil::checkDigit('2030111222') + 1) % 10),
            'phone' => '123',
            'birth_date' => now()->addDay()->format('Y-m-d'),
            'sex' => 'Z',
            'marital_status' => 'inventado',
        ]))->assertJsonValidationErrors(['cuil', 'phone', 'birth_date', 'sex', 'marital_status']);
    }

    public function test_el_cuil_tiene_que_coincidir_con_el_dni_de_la_cuenta(): void
    {
        $this->startInscription();
        $otherDni = Cuil::generate('27999888');

        $this->actingAs($this->user)->putJson(self::URL, $this->validData(['cuil' => $otherDni]))
            ->assertJsonValidationErrors(['cuil' => 'El CUIL no coincide con tu DNI.']);
    }

    public function test_los_mensajes_de_error_estan_en_espanol_y_usan_el_nombre_del_campo(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->putJson(self::URL, $this->validData(['first_name' => '']))
            ->assertJsonValidationErrors(['first_name' => 'El campo nombre es obligatorio.']);
    }

    public function test_no_acepta_textos_demasiado_largos(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->putJson(self::URL, $this->validData(['first_name' => str_repeat('a', 101)]))
            ->assertJsonValidationErrors(['first_name']);
    }
}
