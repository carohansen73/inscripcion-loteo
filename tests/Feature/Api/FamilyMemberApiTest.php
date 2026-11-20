<?php

namespace Tests\Feature\Api;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Rules\Cuil;
use App\Services\FamiliaService;
use App\Services\IdentificacionDePersonasService;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API de madre y padre (o tutora y tutor): GET y PUT /api/inscription/family/{casillero}.
 */
class FamilyMemberApiTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Call::factory()->create();
        $this->usuario = User::factory()->withDni('30111222')->create();
    }

    private function url(string $vinculo): string
    {
        return "/api/inscription/family/{$vinculo}";
    }

    private function pedirBeca(string $tipo, ?User $usuario = null): InscriptionScholarship
    {
        $beca = Scholarship::firstWhere('code', $tipo) ?? Scholarship::factory()->$tipo()->create();

        return app(InscriptionService::class)->enroll($usuario ?? $this->usuario, $beca);
    }

    private function inscripcion(?User $usuario = null): Inscription
    {
        return ($usuario ?? $this->usuario)->person->inscriptions()->firstOrFail();
    }

    /**
     * Un cuerpo válido para cargar a una persona (con ocupación e ingresos, como pide Estudio).
     *
     * @return array<string, mixed>
     */
    private function datos(string $dni = '20111222', array $cambios = []): array
    {
        return [
            'is_absent' => 0,
            'document_number' => $dni,
            'cuil' => Cuil::generate($dni),
            'first_name' => 'Marta',
            'last_name' => 'Gómez',
            'birth_date' => '1975-06-10',
            'sex' => 'F',
            'street' => 'Belgrano',
            'street_number' => '123',
            'city' => 'Tres Arroyos',
            'phone' => '2983 123456',
            'occupation' => 'Empleada',
            'declared_income' => '350000',
            ...$cambios,
        ];
    }

    /* ------------------------------ Acceso ------------------------------ */

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson($this->url('madre'))->assertUnauthorized();
        $this->putJson($this->url('madre'), $this->datos())->assertUnauthorized();
    }

    public function test_sin_inscripcion_responde_403(): void
    {
        $this->actingAs($this->usuario)->getJson($this->url('madre'))->assertForbidden();
        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertForbidden();
    }

    public function test_un_vinculo_inexistente_responde_404(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->getJson($this->url('tio'))->assertNotFound();
    }

    public function test_estudio_no_pide_el_casillero_de_transporte(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->getJson($this->url('progenitor'))->assertForbidden();
        $this->actingAs($this->usuario)->putJson($this->url('progenitor'), $this->datos())->assertForbidden();
    }

    public function test_no_existen_los_casilleros_de_hijo_ni_de_responsable(): void
    {
        $this->pedirBeca('study');

        foreach (['responsable', 'hijo'] as $casillero) {
            $this->actingAs($this->usuario)->getJson($this->url($casillero))->assertNotFound();
            $this->actingAs($this->usuario)->putJson($this->url($casillero), $this->datos())->assertNotFound();
        }
    }

    public function test_un_alumno_mayor_de_transporte_no_carga_familiares(): void
    {
        $this->usuario->person->update(['birth_date' => '2000-01-01']);
        $this->pedirBeca('transport');

        foreach (['madre', 'padre', 'progenitor'] as $vinculo) {
            $this->actingAs($this->usuario)->putJson($this->url($vinculo), $this->datos())->assertForbidden();
        }
    }

    public function test_no_se_puede_editar_en_revision_ni_con_la_beca_retirada(): void
    {
        foreach ([ScholarshipStatus::EnRevision, ScholarshipStatus::Aprobada, ScholarshipStatus::Retirada] as $estado) {
            $this->pedirBeca('study')->forceFill(['status' => $estado])->save();

            $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertForbidden();
        }
    }

    /* ------------------------------ GET ------------------------------ */

    public function test_sin_nada_cargado_devuelve_todo_vacio(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->getJson($this->url('madre'))
            ->assertOk()
            ->assertJsonPath('data.is_absent', 0)
            ->assertJsonPath('data.document_number', null)
            ->assertJsonPath('data.occupation', null);
    }

    public function test_devuelve_lo_ya_cargado(): void
    {
        $this->pedirBeca('study');
        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();

        $this->actingAs($this->usuario)->getJson($this->url('madre'))
            ->assertOk()
            ->assertJsonPath('data.document_number', '20111222')
            ->assertJsonPath('data.first_name', 'Marta')
            ->assertJsonPath('data.birth_date', '1975-06-10')
            ->assertJsonPath('data.occupation', 'Empleada')
            ->assertJsonPath('data.declared_income', '350000.00');
    }

    /* ------------------------------ PUT: Estudio ------------------------------ */

    public function test_estudio_guarda_la_madre_con_ocupacion_e_ingresos(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();

        $persona = Person::firstWhere('document_number', '20111222');

        $this->assertNotNull($persona);
        $this->assertSame('Gómez', $persona->last_name);
        $this->assertSame('2983123456', $persona->phone);

        $this->assertDatabaseHas('household_members', [
            'inscription_id' => $this->inscripcion()->id,
            'person_id' => $persona->id,
            'relationship' => 'madre',
            'is_absent' => false,
            'occupation' => 'Empleada',
            'declared_income' => '350000.00',
        ]);
    }

    public function test_guardar_dos_veces_actualiza_sin_duplicar(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();
        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222', ['occupation' => 'Docente']))->assertOk();

        $this->assertSame(1, HouseholdMember::where('relationship', 'madre')->count());
        $this->assertSame(1, Person::where('document_number', '20111222')->count());
        $this->assertSame('Docente', HouseholdMember::where('relationship', 'madre')->first()->occupation);
    }

    public function test_los_ingresos_aceptan_coma(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->putJson($this->url('madre'), $this->datos('20111222', ['declared_income' => '150000,50']))
            ->assertOk();

        $this->assertSame('150000.50', HouseholdMember::first()->declared_income);
    }

    public function test_estudio_exige_los_datos_ocupacion_e_ingresos(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'document_number', 'cuil', 'first_name', 'last_name', 'birth_date', 'sex',
                'street', 'street_number', 'city', 'occupation', 'declared_income',
            ]);
    }

    public function test_telefono_y_email_son_opcionales(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->putJson($this->url('padre'), $this->datos('20333444', ['phone' => '', 'email' => '']))
            ->assertOk();
    }

    public function test_el_cuil_tiene_que_ser_valido_y_coincidir_con_el_dni(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->putJson($this->url('madre'), $this->datos('20111222', ['cuil' => Cuil::generate('20999888')]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cuil']);
    }

    public function test_no_se_puede_cargar_al_propio_alumno_ni_repetir_a_otro_familiar(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('30111222'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number']);

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();

        // El mismo DNI de la madre, cargado como padre.
        $this->actingAs($this->usuario)->putJson($this->url('padre'), $this->datos('20111222'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number']);
    }

    /* ------------------------------ Ausencia ------------------------------ */

    public function test_estudio_permite_marcar_ausente_con_un_motivo(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->putJson($this->url('padre'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])
            ->assertOk()
            ->assertJsonPath('data.is_absent', 1)
            ->assertJsonPath('data.absence_reason', 'fallecido');

        $this->assertDatabaseHas('household_members', [
            'inscription_id' => $this->inscripcion()->id,
            'relationship' => 'padre',
            'person_id' => null,
            'is_absent' => true,
            'absence_reason' => 'fallecido',
        ]);
    }

    public function test_un_alumno_menor_no_puede_marcar_ausentes_a_la_madre_y_al_padre_a_la_vez(): void
    {
        $this->pedirBeca('study');
        $this->usuario->person->update(['birth_date' => now()->subYears(17)->format('Y-m-d')]);

        $this->actingAs($this->usuario)->putJson($this->url('madre'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])->assertOk();

        // El segundo no se acepta, y lo que ya estaba queda como estaba.
        $this->actingAs($this->usuario)
            ->putJson($this->url('padre'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['absence_reason']);
        $this->assertDatabaseMissing('household_members', ['relationship' => 'padre', 'is_absent' => true]);

        // Cargando a uno de los dos sí puede dejar al otro ausente, en cualquier orden.
        $this->actingAs($this->usuario)->putJson($this->url('padre'), $this->datos('20333444'))->assertOk();
        $this->actingAs($this->usuario)->putJson($this->url('madre'), ['is_absent' => 1, 'absence_reason' => 'sin_vinculo'])->assertOk();
    }

    public function test_un_alumno_mayor_si_puede_marcar_ausentes_a_la_madre_y_al_padre(): void
    {
        $this->pedirBeca('study');
        $this->usuario->person->update(['birth_date' => now()->subYears(25)->format('Y-m-d')]);

        $this->actingAs($this->usuario)->putJson($this->url('madre'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])->assertOk();
        $this->actingAs($this->usuario)->putJson($this->url('padre'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])->assertOk();
    }

    public function test_la_ausencia_exige_un_motivo_valido(): void
    {
        $this->pedirBeca('study');

        foreach ([null, 'se_fue'] as $motivo) {
            $this->actingAs($this->usuario)
                ->putJson($this->url('padre'), ['is_absent' => 1, 'absence_reason' => $motivo])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['absence_reason']);
        }
    }

    public function test_pasar_de_ausente_a_presente_y_al_reves(): void
    {
        $this->pedirBeca('study');
        $url = $this->url('padre');

        $this->actingAs($this->usuario)->putJson($url, ['is_absent' => 1, 'absence_reason' => 'sin_vinculo'])->assertOk();
        $this->actingAs($this->usuario)->putJson($url, $this->datos('20333444'))->assertOk();

        $this->assertDatabaseHas('household_members', ['relationship' => 'padre', 'is_absent' => false, 'absence_reason' => null]);

        $this->actingAs($this->usuario)->putJson($url, ['is_absent' => 1, 'absence_reason' => 'fallecido'])->assertOk();

        $this->assertDatabaseHas('household_members', [
            'relationship' => 'padre', 'is_absent' => true, 'person_id' => null, 'occupation' => null, 'declared_income' => null,
        ]);
        // No se borra a la persona: puede estar en otra inscripción.
        $this->assertNotNull(Person::firstWhere('document_number', '20333444'));
        $this->assertSame(1, HouseholdMember::where('relationship', 'padre')->count());
    }

    /* ------------------------------ Personas compartidas ------------------------------ */

    private function hermano(string $dni): User
    {
        $hermano = User::factory()->withDni($dni)->create();
        $this->pedirBeca('study', $hermano);

        return $hermano;
    }

    public function test_dos_hermanos_comparten_a_la_misma_madre_si_coincide_el_cuil(): void
    {
        $hermano = $this->hermano('31999000');
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();
        $this->actingAs($hermano)->putJson($this->url('madre'), $this->datos('20111222', ['occupation' => 'Docente']))->assertOk();

        $this->assertSame(1, Person::where('document_number', '20111222')->count());

        $personaId = Person::firstWhere('document_number', '20111222')->id;
        $this->assertSame(2, HouseholdMember::where('person_id', $personaId)->count());

        // Cada inscripción conserva lo que declaró (ocupación), pero los datos de la persona son compartidos.
        $this->assertSame('Empleada', HouseholdMember::where('inscription_id', $this->inscripcion()->id)->where('relationship', 'madre')->first()->occupation);
        $this->assertSame('Docente', HouseholdMember::where('inscription_id', $this->inscripcion($hermano)->id)->where('relationship', 'madre')->first()->occupation);
    }

    public function test_el_hermano_puede_corregir_los_datos_compartidos(): void
    {
        $hermano = $this->hermano('31999000');
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();
        $this->actingAs($hermano)->putJson($this->url('madre'), $this->datos('20111222', ['street' => 'Moreno']))->assertOk();

        $this->assertSame('Moreno', Person::firstWhere('document_number', '20111222')->street);
    }

    public function test_el_mismo_dni_con_otro_cuil_se_rechaza(): void
    {
        $hermano = $this->hermano('31999000');
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();

        // 27-...: un CUIL válido para ese DNI pero distinto del que ya está guardado (20-...).
        $otroCuil = Cuil::generate('20111222', '27');

        $this->actingAs($hermano)
            ->putJson($this->url('madre'), $this->datos('20111222', ['cuil' => $otroCuil]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number']);

        $this->assertDatabaseMissing('household_members', ['inscription_id' => $this->inscripcion($hermano)->id]);
    }

    /* ----------- Una persona que ya existe: hay que demostrar que se la conoce (fecha de nacimiento) ----------- */

    public function test_si_la_persona_ya_existe_la_fecha_de_nacimiento_tiene_que_coincidir(): void
    {
        $hermano = $this->hermano('31999000');
        $this->pedirBeca('study');
        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();

        // El hermano sabe el DNI y el CUIL (se calcula del DNI) pero no la fecha: no entra, no ve nada y no pisa nada.
        $respuesta = $this->actingAs($hermano)
            ->putJson($this->url('madre'), $this->datos('20111222', ['birth_date' => '1980-02-02', 'first_name' => 'Falso', 'street' => 'Inventada']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number']);

        $this->assertStringContainsString('No pudimos validar los datos de esa persona', $respuesta->json('errors.document_number.0'));
        $this->assertStringNotContainsString('1975', $respuesta->content());
        $this->assertStringNotContainsString('Marta', $respuesta->content());
        $this->assertDatabaseMissing('household_members', ['inscription_id' => $this->inscripcion($hermano)->id]);

        $marta = Person::firstWhere('document_number', '20111222');
        $this->assertSame('Marta', $marta->first_name);
        $this->assertSame('Belgrano', $marta->street);

        // Con la fecha correcta, sí: comparten a la misma persona.
        $this->actingAs($hermano)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();
        $this->assertSame($marta->id, $this->inscripcion($hermano)->householdMembers()->sole()->person_id);
    }

    public function test_sin_escribir_la_fecha_no_se_enlaza_a_una_persona_que_ya_existe(): void
    {
        $this->pedirBeca('study');
        Person::factory()->create(['document_number' => '20111222', 'cuil' => Cuil::generate('20111222'), 'birth_date' => '1975-06-10']);

        $this->actingAs($this->usuario)
            ->putJson($this->url('madre'), $this->datos('20111222', ['birth_date' => null]))
            ->assertUnprocessable();

        $this->assertSame(0, HouseholdMember::count());
    }

    public function test_equivocarse_de_fecha_muchas_veces_frena_los_intentos(): void
    {
        $this->pedirBeca('study');
        Person::factory()->create(['document_number' => '20111222', 'cuil' => Cuil::generate('20111222'), 'birth_date' => '1975-06-10']);

        for ($i = 1; $i <= IdentificacionDePersonasService::MAX_FALLOS; $i++) {
            $this->actingAs($this->usuario)
                ->putJson($this->url('madre'), $this->datos('20111222', ['birth_date' => '1980-01-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]))
                ->assertUnprocessable();
        }

        // Pasado el límite, ni siquiera la fecha correcta se acepta hasta que pase un rato.
        $respuesta = $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222', ['birth_date' => '1975-06-10']))->assertUnprocessable();
        $this->assertStringContainsString('muchos intentos', $respuesta->json('errors.document_number.0'));
        $this->assertSame(0, HouseholdMember::count());
    }

    public function test_los_datos_de_contacto_de_una_persona_con_cuenta_no_se_muestran_a_quien_la_carga(): void
    {
        $this->pedirBeca('study');
        $madre = User::factory()->withDni('20111222')->create();
        $madre->person->update([
            'cuil' => Cuil::generate('20111222'), 'first_name' => 'Marta', 'last_name' => 'Gómez', 'birth_date' => '1975-06-10',
            'street' => 'Su calle', 'street_number' => '99', 'phone' => '2983999888', 'email' => 'privado@example.test', 'postal_code' => '7500',
        ]);

        $respuesta = $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();

        // Lo que conoce quien la enlaza (DNI, CUIL, nombre, fecha) sí; lo de contacto que escribió ella, no.
        $respuesta->assertJsonPath('data.first_name', 'Marta')->assertJsonPath('data.birth_date', '1975-06-10');
        $this->assertStringNotContainsString('Su calle', $respuesta->content());
        $this->assertStringNotContainsString('2983999888', $respuesta->content());
        $this->assertStringNotContainsString('privado@example.test', $respuesta->content());

        $this->actingAs($this->usuario)->getJson($this->url('madre'))->assertOk()->assertJsonPath('data.street', null)->assertJsonPath('data.phone', null)->assertJsonPath('data.email', null);
    }

    public function test_al_cargar_a_una_persona_existente_sin_cuenta_no_se_borra_lo_que_no_se_mando(): void
    {
        $this->pedirBeca('study');
        $existente = Person::factory()->create([
            'document_number' => '20111222', 'cuil' => Cuil::generate('20111222'), 'birth_date' => '1975-06-10', 'sex' => 'F',
            'email' => 'marta@example.test', 'floor' => '3', 'apartment' => 'B',
        ]);

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();

        // La fecha que figuraba se conserva y el resto se actualiza con lo que mandó.
        $this->assertSame('1975-06-10', $existente->fresh()->birth_date->format('Y-m-d'));
        $this->assertSame('Belgrano', $existente->fresh()->street);
    }

    public function test_una_persona_con_cuenta_propia_no_se_modifica_desde_otra_inscripcion(): void
    {
        $this->pedirBeca('study');
        $madre = User::factory()->withDni('20111222')->create();
        $madre->person->update([
            'cuil' => Cuil::generate('20111222'), 'first_name' => 'Marta', 'last_name' => 'Gómez', 'street' => 'Su calle',
        ]);

        $this->actingAs($this->usuario)
            ->putJson($this->url('madre'), $this->datos('20111222', ['street' => 'Calle cambiada']))
            ->assertOk()
            ->assertJsonPath('data.street', null); // no se le muestra a quien la carga

        $this->assertSame('Su calle', $madre->person->fresh()->street);
        $this->assertSame($madre->person->id, HouseholdMember::first()->person_id);
    }

    public function test_cambiar_el_dni_re_enlaza_sin_pisar_a_la_persona_anterior(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();
        $this->actingAs($this->usuario)
            ->putJson($this->url('madre'), $this->datos('20555666', ['first_name' => 'Otra']))
            ->assertOk();

        $this->assertSame('Marta', Person::firstWhere('document_number', '20111222')->first_name);
        $this->assertSame('Otra', Person::firstWhere('document_number', '20555666')->first_name);
        $this->assertSame(1, HouseholdMember::where('relationship', 'madre')->count());
        $this->assertSame(Person::firstWhere('document_number', '20555666')->id, HouseholdMember::first()->person_id);
    }

    public function test_una_inscripcion_no_toca_los_familiares_de_otra(): void
    {
        $otro = $this->hermano('31999000');
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos())->assertOk();

        $this->actingAs($otro)->getJson($this->url('madre'))
            ->assertOk()
            ->assertJsonPath('data.document_number', null);
    }

    /* ------------------------------ Transporte ------------------------------ */

    public function test_transporte_con_un_alumno_menor_carga_a_su_padre_sin_ingresos(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)
            ->putJson($this->url('progenitor'), $this->datosDeProgenitor('padre'))
            ->assertOk()
            ->assertJsonPath('data.relationship', 'padre');

        $this->assertDatabaseHas('household_members', [
            'relationship' => HouseholdRelationship::Padre->value,
            'occupation' => null,
            'declared_income' => null,
        ]);
    }

    /**
     * Cuerpo válido para el casillero de Transporte (sin ocupación ni ingresos, con el vínculo elegido).
     *
     * @return array<string, mixed>
     */
    private function datosDeProgenitor(string $vinculo, string $dni = '20111222'): array
    {
        $datos = $this->datos($dni, ['relationship' => $vinculo]);
        unset($datos['occupation'], $datos['declared_income']);

        return $datos;
    }

    private function alumnoMenorDeTransporte(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('transport');
    }

    public function test_transporte_la_persona_puede_ser_la_madre_y_se_guarda_como_madre(): void
    {
        $this->alumnoMenorDeTransporte();

        $this->actingAs($this->usuario)
            ->putJson($this->url('progenitor'), $this->datosDeProgenitor('madre'))
            ->assertOk()
            ->assertJsonPath('data.relationship', 'madre');

        $this->assertDatabaseHas('household_members', ['relationship' => 'madre']);
        $this->assertSame(1, HouseholdMember::count());
    }

    public function test_transporte_sin_elegir_a_quien_cargar_da_un_mensaje_entendible(): void
    {
        $this->alumnoMenorDeTransporte();

        $this->actingAs($this->usuario)
            ->putJson($this->url('progenitor'), $this->datosDeProgenitor(''))
            ->assertUnprocessable()
            ->assertJsonPath('errors.relationship.0', 'Elegí a quién vas a cargar: a tu madre (o tutora) o a tu padre (o tutor).');
    }

    public function test_transporte_exige_decir_quien_es_y_solo_acepta_madre_o_padre(): void
    {
        $this->alumnoMenorDeTransporte();

        foreach ([null, 'hijo', 'tio', 'responsable'] as $vinculo) {
            $this->actingAs($this->usuario)
                ->putJson($this->url('progenitor'), $this->datosDeProgenitor($vinculo ?? ''))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['relationship']);
        }
    }

    public function test_transporte_no_permite_cargar_al_padre_con_el_dni_de_la_madre(): void
    {
        $this->alumnoMenorDeTransporte();
        $url = $this->url('progenitor');

        $this->actingAs($this->usuario)->putJson($url, $this->datosDeProgenitor('madre'))->assertOk();

        // Es otra persona (el padre): no puede repetir el DNI de la madre ya cargada.
        $this->actingAs($this->usuario)->putJson($url, $this->datosDeProgenitor('padre'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number']);

        // Con otro DNI se guarda como padre, sin tocar a la madre.
        $this->actingAs($this->usuario)->putJson($url, $this->datosDeProgenitor('padre', '20333444'))->assertOk();

        $this->assertSame(2, HouseholdMember::count());
        $this->assertSame('padre', app(FamiliaService::class)->elegidoParaTransporte($this->inscripcion())->relationship->value);
    }

    /** Estudio cargó a la madre y al padre; el alumno, menor, se anota en Transporte. */
    private function conMadreYPadreDeEstudioYTransporteActiva(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();
        $this->actingAs($this->usuario)->putJson($this->url('padre'), $this->datos('20333444'))->assertOk();
    }

    public function test_en_transporte_elige_entre_la_madre_y_el_padre_ya_cargados_y_se_ven_sus_datos(): void
    {
        $this->conMadreYPadreDeEstudioYTransporteActiva();
        $transporte = fn () => $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario);

        // Sin haber elegido, con los dos cargados no hay ninguno elegido.
        $transporte()->getJson($this->url('progenitor'))->assertOk()->assertJsonPath('data.document_number', null);

        // Al elegir al padre se le traen los datos que ya cargó Estudio.
        $transporte()->getJson($this->url('progenitor').'?relationship=padre')
            ->assertOk()
            ->assertJsonPath('data.relationship', 'padre')
            ->assertJsonPath('data.document_number', '20333444');

        // Lo guarda sin pisar a la madre ni los ingresos que cargó Estudio.
        $transporte()->putJson($this->url('progenitor'), $this->datosDeProgenitor('padre', '20333444'))->assertOk();

        $this->assertSame(2, HouseholdMember::count());
        $this->assertSame('20111222', HouseholdMember::firstWhere('relationship', 'madre')->person->document_number);
        $this->assertSame('padre', app(FamiliaService::class)->elegidoParaTransporte($this->inscripcion())->relationship->value);
        $transporte()->getJson($this->url('progenitor'))->assertJsonPath('data.relationship', 'padre');
    }

    public function test_en_transporte_no_se_puede_elegir_a_quien_se_declaro_ausente_en_estudio(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();
        $this->actingAs($this->usuario)->putJson($this->url('padre'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])->assertOk();

        $transporte = fn () => $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario);

        $this->assertSame([HouseholdRelationship::Madre], app(FamiliaService::class)->vinculosElegibles($this->inscripcion()));
        $transporte()->putJson($this->url('progenitor'), $this->datosDeProgenitor('padre', '20333444'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['relationship']);

        // Con una sola persona presente, esa es la de Transporte aunque no haya elegido.
        $this->assertSame('madre', app(FamiliaService::class)->elegidoParaTransporte($this->inscripcion())->relationship->value);
    }

    public function test_en_la_pantalla_de_transporte_solo_se_ofrece_a_quien_no_esta_ausente(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('study');
        $this->pedirBeca('transport');
        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();
        $this->actingAs($this->usuario)->putJson($this->url('padre'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])->assertOk();

        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->get(route('inscripcion.progenitor'))
            ->assertOk()
            ->assertSee('Mi madre o tutora')
            ->assertDontSee('Mi padre o tutor');
    }

    public function test_si_cargo_a_un_progenitor_en_transporte_estudio_lo_tiene_cargado_y_solo_pide_lo_que_falta(): void
    {
        $this->alumnoMenorDeTransporte();
        $this->actingAs($this->usuario)->putJson($this->url('progenitor'), $this->datosDeProgenitor('madre'))->assertOk();

        $this->pedirBeca('study');

        // En Estudio la madre ya viene con lo que cargó en Transporte; faltan solo la ocupación y los ingresos.
        $this->withSession(['beca_activa' => 'study'])->actingAs($this->usuario)->getJson($this->url('madre'))
            ->assertOk()
            ->assertJsonPath('data.document_number', '20111222')
            ->assertJsonPath('data.first_name', 'Marta')
            ->assertJsonPath('data.occupation', null)
            ->assertJsonPath('data.declared_income', null);

        $this->withSession(['beca_activa' => 'study'])->actingAs($this->usuario)
            ->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();

        $this->assertSame(1, HouseholdMember::count());
    }

    public function test_transporte_devuelve_lo_ya_cargado_con_su_vinculo(): void
    {
        $this->alumnoMenorDeTransporte();
        $this->actingAs($this->usuario)->putJson($this->url('progenitor'), $this->datosDeProgenitor('padre'))->assertOk();

        $this->actingAs($this->usuario)->getJson($this->url('progenitor'))
            ->assertOk()
            ->assertJsonPath('data.relationship', 'padre')
            ->assertJsonPath('data.document_number', '20111222');
    }

    public function test_si_primero_pidio_transporte_la_madre_cargada_se_reutiliza_en_estudio(): void
    {
        $this->alumnoMenorDeTransporte();
        $this->actingAs($this->usuario)->putJson($this->url('progenitor'), $this->datosDeProgenitor('madre'))->assertOk();

        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->getJson($this->url('madre'))
            ->assertOk()
            ->assertJsonPath('data.document_number', '20111222');
        // Rige Estudio: ya no se pide el casillero de Transporte.
        $this->actingAs($this->usuario)->getJson($this->url('progenitor'))->assertForbidden();
    }

    public function test_si_primero_pidio_estudio_la_madre_cargada_se_reutiliza_en_transporte(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $estudio = $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();

        // Retira Estudio: queda solo Transporte y se pide el casillero de Transporte, con la madre ya cargada.
        app(InscriptionService::class)->withdraw($this->usuario, $estudio);

        $this->actingAs($this->usuario)->getJson($this->url('progenitor'))
            ->assertOk()
            ->assertJsonPath('data.relationship', 'madre')
            ->assertJsonPath('data.document_number', '20111222');
    }

    public function test_en_transporte_no_se_pisa_al_padre_ya_cargado_al_cargar_a_la_madre(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $estudio = $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->actingAs($this->usuario)->putJson($this->url('madre'), $this->datos('20111222'))->assertOk();
        $this->actingAs($this->usuario)->putJson($this->url('padre'), $this->datos('20333444'))->assertOk();

        app(InscriptionService::class)->withdraw($this->usuario, $estudio);

        // Solo Transporte: elige a su madre con otra persona. Hay una sola madre por inscripción, así que
        // se cambia la madre; el padre queda como estaba.
        $this->actingAs($this->usuario)
            ->putJson($this->url('progenitor'), $this->datosDeProgenitor('madre', '20555666'))
            ->assertOk();

        $this->assertSame(2, HouseholdMember::count());
        $this->assertSame(
            ['madre' => '20555666', 'padre' => '20333444'],
            HouseholdMember::with('person')->get()->mapWithKeys(fn ($m) => [$m->relationship->value => $m->person->document_number])->sortKeys()->all(),
        );
    }

    public function test_transporte_no_permite_ausencia_ni_pide_ingresos(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('transport');

        // is_absent se ignora: se siguen exigiendo los datos de la persona.
        $this->actingAs($this->usuario)
            ->putJson($this->url('progenitor'), ['is_absent' => 1, 'absence_reason' => 'fallecido'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number', 'cuil', 'first_name']);
    }
}
