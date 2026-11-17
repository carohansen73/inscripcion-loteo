<?php

namespace Tests\Feature\Api;

use App\Enums\AbsenceReason;
use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Document;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\PaymentAccount;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Rules\Cbu;
use App\Rules\Cuil;
use App\Services\InscriptionService;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cuenta de cobro: POST /api/payment-account y las pantallas que la muestran (/cuenta y Mi panel).
 */
class PaymentAccountApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/payment-account';

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        // Las pantallas piden el JS compilado por Vite; los tests no dependen del build.
        $this->withoutVite();
        Storage::fake('local');
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class]);

        Call::factory()->create();

        // Un alumno mayor de edad con sus datos completos, como queda después de la inscripción.
        $this->usuario = User::factory()->withDni('30111222')->create();
        $this->usuario->person->update([
            'cuil' => Cuil::generate('30111222'),
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'birth_date' => '2000-01-01',
        ]);
    }

    /**
     * Pide la beca y la deja aprobada.
     */
    private function becaAprobada(string $codigo, ?User $usuario = null): Inscription
    {
        $usuario ??= $this->usuario;

        $pedida = app(InscriptionService::class)->enroll($usuario, Scholarship::firstWhere('code', $codigo));
        $pedida->forceFill(['status' => ScholarshipStatus::Aprobada])->save();

        return $usuario->person->inscriptions()->firstOrFail();
    }

    private function agregarFamiliar(Inscription $inscripcion, HouseholdRelationship $vinculo, array $persona = [], array $miembro = []): HouseholdMember
    {
        return HouseholdMember::factory()->create([
            'inscription_id' => $inscripcion->id,
            'person_id' => Person::factory()->complete()->create($persona)->id,
            'relationship' => $vinculo,
            ...$miembro,
        ]);
    }

    private function captura(): UploadedFile
    {
        return UploadedFile::fake()->image('captura.png', 900, 1800);
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(string $titular = 'alumno', array $cambios = []): array
    {
        return [
            'holder' => $titular,
            'cbu' => Cbu::generar(),
            'imagen' => $this->captura(),
            ...$cambios,
        ];
    }

    private function cargar(array $datos, ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? $this->usuario)->postJson(self::URL, $datos);
    }

    /* ------------------------------ Acceso ------------------------------ */

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson(self::URL, $this->datos())->assertUnauthorized();
    }

    public function test_sin_una_beca_aprobada_no_puede_cargarla(): void
    {
        $inscripcion = $this->becaAprobada('study');
        $inscripcion->scholarships()->update(['status' => ScholarshipStatus::EnRevision]);

        $this->cargar($this->datos())->assertForbidden();

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_sin_inscripcion_no_puede_cargarla(): void
    {
        $this->cargar($this->datos())->assertForbidden();
    }

    public function test_con_la_convocatoria_cerrada_igual_puede_cargarla(): void
    {
        $this->becaAprobada('study');
        Call::query()->update(['closes_at' => now()->subDay()]);

        $this->cargar($this->datos())->assertCreated();
    }

    /* --------------------- Cuenta del propio alumno --------------------- */

    public function test_el_alumno_carga_su_cuenta_con_la_imagen(): void
    {
        $inscripcion = $this->becaAprobada('study');
        $cbu = Cbu::generar();

        $this->cargar($this->datos('alumno', ['cbu' => $cbu]))
            ->assertCreated()
            ->assertJsonPath('data.ultimos_digitos', substr($cbu, -4))
            ->assertJsonPath('data.titular', 'Ana Pérez');

        $cuenta = PaymentAccount::firstOrFail();

        $this->assertSame($cbu, $cuenta->cbu);
        $this->assertSame($this->usuario->person->id, $cuenta->person_id);
        $this->assertSame($this->usuario->id, $cuenta->created_by);
        $this->assertSame($cuenta->id, $inscripcion->refresh()->payment_account_id);

        $imagen = $cuenta->document;
        $this->assertSame('cbu_image', $imagen->documentType->code);
        $this->assertSame($this->usuario->person->id, $imagen->person_id);
        $this->assertNull($imagen->inscription_id);
        $this->assertSame('image/jpeg', $imagen->mime);
        Storage::disk('local')->assertExists($imagen->path);
    }

    public function test_el_cbu_se_guarda_cifrado_y_no_sale_en_la_respuesta_ni_en_el_historial(): void
    {
        $inscripcion = $this->becaAprobada('study');
        $cbu = Cbu::generar();

        $respuesta = $this->cargar($this->datos('alumno', ['cbu' => $cbu]))->assertCreated();

        $this->assertStringNotContainsString($cbu, $respuesta->getContent());
        $this->assertNotSame($cbu, DB::table('payment_accounts')->value('cbu'));
        $this->assertStringNotContainsString($cbu, json_encode(PaymentAccount::firstOrFail()->toArray()));

        $evento = $inscripcion->events()->where('type', InscriptionEventType::CuentaCargada)->firstOrFail();
        $this->assertStringNotContainsString($cbu, (string) $evento->message);
        $this->assertSame($this->usuario->id, $evento->actor_id);
    }

    public function test_acepta_el_cbu_con_espacios_o_guiones(): void
    {
        $this->becaAprobada('study');
        $cbu = Cbu::generar();

        $escrito = substr($cbu, 0, 8).' '.substr($cbu, 8, 14);

        $this->cargar($this->datos('alumno', ['cbu' => $escrito]))->assertCreated();

        $this->assertSame($cbu, PaymentAccount::firstOrFail()->cbu);
    }

    public function test_guarda_un_pdf_tal_cual(): void
    {
        $this->becaAprobada('study');
        $pdf = UploadedFile::fake()->createWithContent('cbu.pdf', "%PDF-1.4\n".str_repeat('a', 2048)."\n%%EOF");

        $this->cargar($this->datos('alumno', ['imagen' => $pdf]))->assertCreated();

        $this->assertSame('application/pdf', PaymentAccount::firstOrFail()->document->mime);
    }

    public function test_si_la_imagen_no_es_de_un_formato_permitido_el_error_sale_en_imagen(): void
    {
        $this->becaAprobada('study');
        $texto = UploadedFile::fake()->createWithContent('cbu.png', 'esto no es una imagen');

        $this->cargar($this->datos('alumno', ['imagen' => $texto]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('imagen');

        $this->assertDatabaseCount('payment_accounts', 0);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_la_imagen_es_obligatoria(): void
    {
        $this->becaAprobada('study');

        $this->cargar(['holder' => 'alumno', 'cbu' => Cbu::generar()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('imagen');
    }

    public function test_el_cbu_tiene_que_ser_valido_y_del_banco_provincia(): void
    {
        $this->becaAprobada('study');

        $malos = [
            'de otro banco' => Cbu::generar('0110000'),
            'con un número equivocado' => substr(Cbu::generar(), 0, 21).((((int) Cbu::generar()[21]) + 1) % 10),
            'corto' => '0140000123',
            'vacío' => '',
        ];

        foreach ($malos as $caso => $cbu) {
            $this->cargar($this->datos('alumno', ['cbu' => $cbu]))
                ->assertUnprocessable($caso)
                ->assertJsonValidationErrors('cbu');
        }

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_pide_los_datos_del_alumno_que_le_falten(): void
    {
        $this->becaAprobada('study');
        $this->usuario->person->update(['cuil' => null]);

        $this->cargar($this->datos('alumno'))->assertUnprocessable()->assertJsonValidationErrors('cuil');

        $this->cargar($this->datos('alumno', ['cuil' => Cuil::generate('30111222')]))->assertCreated();

        $this->assertSame(Cuil::generate('30111222'), $this->usuario->person->refresh()->cuil);
        $this->assertSame('Ana', $this->usuario->person->first_name);
    }

    public function test_el_cuil_tiene_que_coincidir_con_el_dni(): void
    {
        $this->becaAprobada('study');
        $this->usuario->person->update(['cuil' => null]);

        $this->cargar($this->datos('alumno', ['cuil' => Cuil::generate('20999888')]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cuil');
    }

    /* ---------------------------- Quién es titular ---------------------------- */

    public function test_solo_se_puede_elegir_entre_el_alumno_la_madre_y_el_padre(): void
    {
        $this->becaAprobada('study');

        foreach (['hijo', 'otra_persona', ''] as $titular) {
            $this->cargar($this->datos($titular))->assertUnprocessable()->assertJsonValidationErrors('holder');
        }
    }

    public function test_el_alumno_menor_de_transporte_no_puede_ser_el_titular(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $inscripcion = $this->becaAprobada('transport');
        $this->agregarFamiliar($inscripcion, HouseholdRelationship::Madre);

        $this->cargar($this->datos('alumno'))->assertUnprocessable()->assertJsonValidationErrors('holder');
        $this->cargar($this->datos('madre'))->assertCreated();
    }

    public function test_el_alumno_menor_de_estudio_si_puede_ser_el_titular(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(17)->format('Y-m-d')]);
        $this->becaAprobada('study');

        $this->cargar($this->datos('alumno'))->assertCreated();
    }

    public function test_si_pidio_las_dos_becas_pero_solo_se_aprobo_transporte_el_menor_no_es_titular(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $inscripcion = $this->becaAprobada('transport');
        app(InscriptionService::class)->enroll($this->usuario, Scholarship::firstWhere('code', 'study'));
        $this->agregarFamiliar($inscripcion, HouseholdRelationship::Padre);

        $this->cargar($this->datos('alumno'))->assertUnprocessable()->assertJsonValidationErrors('holder');
    }

    public function test_la_madre_ya_cargada_puede_ser_la_titular_sin_pedir_sus_datos(): void
    {
        $inscripcion = $this->becaAprobada('study');
        $madre = $this->agregarFamiliar($inscripcion, HouseholdRelationship::Madre);

        $this->cargar($this->datos('madre'))->assertCreated();

        $cuenta = PaymentAccount::firstOrFail();
        $this->assertSame($madre->person_id, $cuenta->person_id);
        $this->assertSame($madre->person_id, $cuenta->document->person_id);
        $this->assertSame('madre', $cuenta->document->subject->value);
    }

    public function test_a_la_madre_ya_cargada_solo_se_le_completa_lo_que_faltaba(): void
    {
        $inscripcion = $this->becaAprobada('study');
        $madre = $this->agregarFamiliar($inscripcion, HouseholdRelationship::Madre, ['cuil' => null, 'first_name' => 'Marta']);

        $this->cargar($this->datos('madre', ['first_name' => 'Otro', 'cuil' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cuil');

        $this->cargar($this->datos('madre', ['first_name' => 'Otro', 'cuil' => Cuil::generate($madre->person->document_number)]))
            ->assertCreated();

        $this->assertSame('Marta', $madre->person->refresh()->first_name);
        $this->assertSame(Cuil::generate($madre->person->document_number), $madre->person->cuil);
    }

    public function test_si_la_madre_no_esta_cargada_se_piden_sus_cinco_datos_y_queda_como_madre(): void
    {
        $inscripcion = $this->becaAprobada('transport');

        $this->cargar($this->datos('madre'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['document_number', 'cuil', 'first_name', 'last_name', 'birth_date']);

        $this->assertSame(0, $inscripcion->householdMembers()->count());

        $this->cargar($this->datos('madre', [
            'document_number' => '20.555.666',
            'cuil' => Cuil::generate('20555666', '27'),
            'first_name' => 'Marta',
            'last_name' => 'Gómez',
            'birth_date' => '1975-06-10',
        ]))->assertCreated()->assertJsonPath('data.titular', 'Marta Gómez')->assertJsonPath('data.vinculo', 'Madre o tutora');

        $miembro = $inscripcion->householdMembers()->with('person')->sole();
        $this->assertSame(HouseholdRelationship::Madre, $miembro->relationship);
        $this->assertFalse($miembro->is_absent);
        $this->assertSame('20555666', $miembro->person->document_number);
        $this->assertSame($miembro->person_id, PaymentAccount::firstOrFail()->person_id);
    }

    public function test_el_titular_nuevo_no_puede_tener_el_dni_del_alumno_ni_el_de_otro_familiar(): void
    {
        $inscripcion = $this->becaAprobada('transport');
        $padre = $this->agregarFamiliar($inscripcion, HouseholdRelationship::Padre);

        foreach (['30111222', $padre->person->document_number] as $dni) {
            $this->cargar($this->datos('madre', [
                'document_number' => $dni,
                'cuil' => Cuil::generate($dni),
                'first_name' => 'Marta',
                'last_name' => 'Gómez',
            ]))->assertUnprocessable()->assertJsonValidationErrors('document_number');
        }

        $this->assertSame(1, $inscripcion->householdMembers()->count());
    }

    public function test_si_el_dni_del_titular_ya_existia_con_otro_cuil_no_se_guarda(): void
    {
        $this->becaAprobada('transport');
        Person::factory()->complete()->create(['document_number' => '20555666', 'birth_date' => '1975-06-10']);

        $this->cargar($this->datos('madre', [
            'document_number' => '20555666',
            'cuil' => Cuil::generate('20555666', '27'),
            'first_name' => 'Marta',
            'last_name' => 'Gómez',
            'birth_date' => '1975-06-10',
        ]))->assertUnprocessable()->assertJsonValidationErrors('document_number');

        $this->assertDatabaseCount('payment_accounts', 0);
    }

    public function test_si_el_titular_ya_existia_la_fecha_de_nacimiento_tiene_que_coincidir(): void
    {
        $inscripcion = $this->becaAprobada('transport');
        $existente = Person::factory()->complete()->create([
            'document_number' => '20555666', 'cuil' => Cuil::generate('20555666'), 'birth_date' => '1975-06-10', 'first_name' => 'Marta', 'last_name' => 'Original',
        ]);

        $datos = fn (string $fecha) => $this->datos('madre', [
            'document_number' => '20555666', 'cuil' => Cuil::generate('20555666'),
            'first_name' => 'Inventada', 'last_name' => 'Falsa', 'birth_date' => $fecha,
        ]);

        // Con otra fecha: aviso genérico, nada se guarda ni se modifica, y no se revela qué figura.
        $respuesta = $this->cargar($datos('1980-01-01'))->assertUnprocessable()->assertJsonValidationErrors('document_number');
        $this->assertStringContainsString('No pudimos validar los datos de esa persona', $respuesta->json('errors.document_number.0'));
        $this->assertStringNotContainsString('1975', $respuesta->content());
        $this->assertStringNotContainsString('Original', $respuesta->content());
        $this->assertSame(0, $inscripcion->householdMembers()->count());
        $this->assertDatabaseCount('payment_accounts', 0);
        $this->assertSame('Original', $existente->fresh()->last_name);

        // Con la fecha correcta: se enlaza (y la fecha que figuraba no se toca).
        $this->cargar($datos('1975-06-10'))->assertCreated();
        $this->assertSame($existente->id, $inscripcion->householdMembers()->sole()->person_id);
        $this->assertSame('1975-06-10', $existente->fresh()->birth_date->format('Y-m-d'));
    }

    public function test_un_progenitor_ausente_no_puede_ser_titular(): void
    {
        $inscripcion = $this->becaAprobada('study');
        HouseholdMember::factory()->create([
            'inscription_id' => $inscripcion->id,
            'person_id' => null,
            'relationship' => HouseholdRelationship::Padre,
            'is_absent' => true,
            'absence_reason' => AbsenceReason::Fallecido,
        ]);

        $this->cargar($this->datos('padre'))->assertUnprocessable()->assertJsonValidationErrors('holder');
    }

    /* ----------------------------- Cambiar la cuenta ----------------------------- */

    public function test_cambiar_de_cuenta_crea_una_nueva_y_conserva_la_anterior(): void
    {
        $inscripcion = $this->becaAprobada('study');

        $this->cargar($this->datos('alumno'))->assertCreated();
        $primera = PaymentAccount::firstOrFail();

        $segundoCbu = Cbu::generar('0140123', '9876543210987');
        $this->cargar($this->datos('alumno', ['cbu' => $segundoCbu]))->assertCreated();

        $this->assertSame(2, PaymentAccount::count());
        $this->assertSame($segundoCbu, $inscripcion->refresh()->paymentAccount->cbu);
        $this->assertNotSame($primera->id, $inscripcion->payment_account_id);

        // La imagen de la cuenta anterior sigue guardada.
        Storage::disk('local')->assertExists($primera->document->path);
        $this->assertSame(2, $inscripcion->events()->where('type', InscriptionEventType::CuentaCargada)->count());
    }

    public function test_una_cuenta_rechazada_no_deja_archivos_guardados(): void
    {
        $this->becaAprobada('study');

        $this->cargar($this->datos('alumno', ['cbu' => '0140000']))->assertUnprocessable();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /* ------------------------------ Imagen privada ------------------------------ */

    public function test_la_imagen_del_cbu_es_privada_solo_la_ve_el_alumno(): void
    {
        $this->becaAprobada('study');
        $this->cargar($this->datos('alumno'))->assertCreated();
        $imagen = Document::firstOrFail();

        $this->actingAs($this->usuario)->get("/documentos/{$imagen->id}")->assertOk();

        $otro = User::factory()->withDni('27333444')->create();
        $this->actingAs($otro)->get("/documentos/{$imagen->id}")->assertNotFound();
    }

    public function test_un_alumno_no_puede_cargar_la_cuenta_en_la_inscripcion_de_otro(): void
    {
        $this->becaAprobada('study');
        $otro = User::factory()->withDni('27333444')->create();

        $this->cargar($this->datos('alumno'), $otro)->assertForbidden();
    }

    /* ------------------------------ Pantallas ------------------------------ */

    public function test_la_pantalla_de_la_cuenta_redirige_si_no_hay_beca_aprobada(): void
    {
        $this->actingAs($this->usuario)->get('/cuenta')->assertRedirect(route('panel'));
    }

    public function test_la_pantalla_aclara_que_es_una_sola_cuenta_y_ofrece_los_titulares(): void
    {
        $inscripcion = $this->becaAprobada('study');
        $this->agregarFamiliar($inscripcion, HouseholdRelationship::Madre, ['first_name' => 'Marta', 'last_name' => 'Gómez']);

        $this->actingAs($this->usuario)->get('/cuenta')
            ->assertOk()
            ->assertSee('una sola cuenta', false)
            ->assertSee('Yo, el alumno')
            ->assertSee('Mi madre o tutora (Marta Gómez)')
            ->assertSee('Mi padre o tutor');
    }

    public function test_la_pantalla_muestra_solo_los_ultimos_digitos_del_cbu(): void
    {
        $this->becaAprobada('study');
        $cbu = Cbu::generar();
        $this->cargar($this->datos('alumno', ['cbu' => $cbu]))->assertCreated();

        $this->actingAs($this->usuario)->get('/cuenta')
            ->assertOk()
            ->assertSee('terminado en')
            ->assertSee(substr($cbu, -4))
            ->assertDontSee($cbu);
    }

    public function test_mi_panel_avisa_que_hay_que_cargar_la_cuenta_solo_con_una_beca_aprobada(): void
    {
        $this->actingAs($this->usuario)->get('/panel')->assertOk()->assertDontSee('cuenta de cobro');

        $this->becaAprobada('study');

        $this->actingAs($this->usuario)->get('/panel')
            ->assertOk()
            ->assertSee('Cargá tu cuenta de cobro')
            ->assertSee('Es una sola cuenta para todas tus becas aprobadas');
    }

    public function test_mi_panel_muestra_la_cuenta_ya_cargada_sin_el_cbu_entero(): void
    {
        $this->becaAprobada('study');
        $cbu = Cbu::generar();
        $this->cargar($this->datos('alumno', ['cbu' => $cbu]))->assertCreated();

        $this->actingAs($this->usuario)->get('/panel')
            ->assertOk()
            ->assertSee('Tu cuenta de cobro está cargada')
            ->assertSee('CBU terminado en '.substr($cbu, -4))
            ->assertDontSee($cbu);
    }

    public function test_al_guardar_queda_un_aviso_para_mostrar_en_mi_panel(): void
    {
        $this->becaAprobada('study');

        $this->cargar($this->datos('alumno'))->assertCreated()->assertSessionHas('status');
    }
}
