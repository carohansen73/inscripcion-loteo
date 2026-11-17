<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ScholarshipStatus;
use App\Mail\EstadoDeInscripcionCambiado;
use App\Mail\InscripcionEnviada;
use App\Models\Call;
use App\Models\Document;
use App\Models\Inscription;
use App\Models\Institution;
use App\Models\PaymentAccount;
use App\Models\User;
use App\Rules\Cbu;
use App\Rules\Cuil;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * El recorrido completo de una beca de Estudio, de punta a punta y solo por HTTP (como lo haría el navegador):
 * registrarse → verificar el mail → inscribirse → completar cada paso y subir los documentos → enviar → la
 * administración revisa los documentos y aprueba → el alumno carga la cuenta → la administración la verifica y exporta.
 * Al final, que otro alumno no pueda ver nada de esa inscripción.
 *
 * Si este test se rompe, algo del recorrido real dejó de andar aunque cada pieza tenga su propio test. Para cada pieza
 * por separado, ver los tests de cada paso (`tests/Feature/Api/*`, `EnvioTest`, `Admin/*`).
 */
class FlujoDePuntaAPuntaTest extends TestCase
{
    use RefreshDatabase;

    private const DNI = '30111222';

    private const CLAVE = 'una-clave-larga-123';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        Mail::fake();
        Notification::fake();

        $this->seed([RoleSeeder::class, ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);
        Call::factory()->create();
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('documento.pdf', "%PDF-1.4\n".str_repeat('a', 10 * 1024)."\n%%EOF");
    }

    /** Sube un archivo a cada documento que se pide en ese paso (los obligatorios y los opcionales). */
    private function subirDocumentosDelPaso(User $alumno, string $paso): void
    {
        $pedidos = $this->actingAs($alumno)->getJson('/api/inscription/documents?step='.$paso)->assertOk()->json('data');

        foreach ($pedidos as $pedido) {
            $this->actingAs($alumno)
                ->postJson('/api/inscription/documents', ['key' => $pedido['key'], 'archivo' => $this->pdf()])
                ->assertSuccessful();
        }
    }

    public function test_el_recorrido_completo_de_una_beca_de_transporte_de_un_alumno_menor(): void
    {
        $alumno = User::factory()->withDni('45111222')->create();
        $alumno->assignRole('member');
        $alumno->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);

        $this->actingAs($alumno)->post('/inscripciones/transport')
            ->assertSessionMissing('error')
            ->assertRedirect(route('inscripcion.identidad'));

        // Menor de edad: en Transporte se pide un solo familiar (no hay pantallas de madre y padre ni "extra").
        foreach (['identidad', 'estudios', 'progenitor', 'revisar'] as $pantalla) {
            $this->actingAs($alumno)->get('/inscripcion/'.$pantalla)->assertOk();
        }
        $this->actingAs($alumno)->get('/inscripcion/madre')->assertRedirect();

        $this->actingAs($alumno)->putJson('/api/inscription/identity', [
            'first_name' => 'Luz', 'last_name' => 'Díaz', 'cuil' => Cuil::generate('45111222'),
            'birth_date' => $alumno->person->birth_date->format('Y-m-d'), 'sex' => 'F', 'marital_status' => 'soltero',
            'phone' => '2983 123456', 'street' => 'Mitre', 'street_number' => '45', 'city' => 'Tres Arroyos', 'postal_code' => '7500',
        ])->assertOk();

        $this->actingAs($alumno)->putJson('/api/inscription/studies', [
            'career' => 'Secundario', 'institution_id' => (string) Institution::factory()->create()->id, 'ticket_price' => '1500',
        ])->assertOk();

        $this->actingAs($alumno)->putJson('/api/inscription/family/progenitor', [
            'relationship' => 'madre', 'document_number' => '20111222', 'cuil' => Cuil::generate('20111222'),
            'first_name' => 'Marta', 'last_name' => 'Díaz', 'birth_date' => '1975-06-10', 'sex' => 'F',
            'street' => 'Mitre', 'street_number' => '45', 'city' => 'Tres Arroyos', 'phone' => '2983 123456',
        ])->assertOk();

        foreach (['identidad', 'estudios', 'progenitor'] as $paso) {
            $this->subirDocumentosDelPaso($alumno, $paso);
        }

        $this->actingAs($alumno)->post('/inscripcion/enviar')->assertRedirect(route('panel'))->assertSessionHas('status');
        Mail::assertQueued(InscripcionEnviada::class);

        $inscripcion = $alumno->person->inscriptions()->firstOrFail();
        $this->assertSame(ScholarshipStatus::EnRevision, $inscripcion->scholarships()->firstOrFail()->status);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.inscripciones.transporte'))->assertOk()->assertSee('Díaz');
        $this->actingAs($admin)->get(route('admin.inscripciones.ver', $inscripcion))->assertOk()->assertSee('Valor del pasaje (por viaje)');
    }

    public function test_el_recorrido_completo_de_una_beca_de_estudio(): void
    {
        /* ------------------------------ 1. Registrarse y verificar el mail ------------------------------ */

        $this->post('/register', [
            'dni' => self::DNI,
            'birth_date' => '2000-05-17',
            'email' => 'ana@example.test',
            'password' => self::CLAVE,
            'password_confirmation' => self::CLAVE,
        ])->assertRedirect(route('panel', absolute: false));

        $alumno = User::firstWhere('email', 'ana@example.test');
        $this->assertAuthenticated();

        // Sin verificar el mail no se entra al sitio del alumno.
        $this->get('/panel')->assertRedirect(route('verification.notice', absolute: false));

        Notification::assertSentTo($alumno, VerifyEmail::class, function (VerifyEmail $aviso) use ($alumno) {
            $this->get($aviso->toMail($alumno)->actionUrl)->assertRedirect();

            return true;
        });

        $alumno = $alumno->fresh();
        $this->assertNotNull($alumno->email_verified_at);
        $this->actingAs($alumno)->get('/panel')->assertOk();

        /* ------------------------------ 2. Inscribirse y completar los pasos ------------------------------ */

        $this->actingAs($alumno)->post('/inscripciones/study')
            ->assertSessionMissing('error')
            ->assertRedirect(route('inscripcion.identidad'));
        $inscripcion = $alumno->person->inscriptions()->firstOrFail();

        foreach (['identidad', 'estudios', 'madre', 'padre', 'extra', 'revisar'] as $pantalla) {
            $this->actingAs($alumno)->get('/inscripcion/'.$pantalla)->assertOk();
        }

        $this->actingAs($alumno)->putJson('/api/inscription/identity', [
            'first_name' => 'Ana', 'last_name' => 'Pérez', 'cuil' => Cuil::generate(self::DNI),
            'birth_date' => '2000-05-17', 'sex' => 'F', 'marital_status' => 'soltero', 'phone' => '2983 123456',
            'street' => 'Belgrano', 'street_number' => '123', 'city' => 'Tres Arroyos', 'postal_code' => '7500',
        ])->assertOk();

        $this->actingAs($alumno)->putJson('/api/inscription/studies', [
            'career' => 'Profesorado de Historia', 'career_year' => '2do año',
            'institution_id' => (string) Institution::factory()->create()->id,
            'institution_other' => '', 'establishment_city' => 'Bahía Blanca',
        ])->assertOk();

        foreach (['madre' => '20111222', 'padre' => '20333444'] as $casillero => $dni) {
            $this->actingAs($alumno)->putJson('/api/inscription/family/'.$casillero, [
                'is_absent' => 0, 'document_number' => $dni, 'cuil' => Cuil::generate($dni),
                'first_name' => ucfirst($casillero), 'last_name' => 'Gómez', 'birth_date' => '1975-06-10', 'sex' => 'F',
                'street' => 'Belgrano', 'street_number' => '123', 'city' => 'Tres Arroyos', 'phone' => '2983 123456',
                'occupation' => 'Empleado', 'declared_income' => '350000',
            ])->assertOk();
        }

        $this->actingAs($alumno)->putJson('/api/inscription/extra', [
            'housing' => 'alquila', 'has_vehicle' => 0, 'occupation' => 'Repositor', 'declared_income' => '180000',
        ])->assertOk();

        foreach (['identidad', 'estudios', 'madre', 'padre', 'extra'] as $paso) {
            $this->subirDocumentosDelPaso($alumno, $paso);
        }

        /* ------------------------------ 3. Enviar ------------------------------ */

        $this->actingAs($alumno)->post('/inscripcion/enviar')->assertRedirect(route('panel'))->assertSessionHas('status');

        $inscripcion = $inscripcion->fresh();
        $this->assertNotNull($inscripcion->submitted_at);
        $this->assertSame(ScholarshipStatus::EnRevision, $inscripcion->scholarships()->firstOrFail()->status);
        Mail::assertQueued(InscripcionEnviada::class);

        // Ya enviada, el alumno no puede tocar nada (ni los datos ni los archivos) ni volver a mandarla.
        $this->actingAs($alumno)->putJson('/api/inscription/extra', ['housing' => 'propia', 'has_vehicle' => 1, 'occupation' => 'Otro', 'declared_income' => '1'])->assertForbidden();
        $this->actingAs($alumno)->putJson('/api/inscription/identity', ['first_name' => 'Otra'])->assertForbidden();
        $this->actingAs($alumno)->postJson('/api/inscription/documents', ['key' => 'x', 'archivo' => $this->pdf()])->assertForbidden();
        $this->actingAs($alumno)->deleteJson('/api/inscription/documents/'.Document::firstOrFail()->id)->assertForbidden();
        $this->actingAs($alumno)->post('/inscripcion/enviar')->assertRedirect(route('panel'))->assertSessionHas('error');
        $this->assertSame('Ana', $alumno->person->fresh()->first_name);

        /* ------------------------------ 4. La administración revisa y aprueba ------------------------------ */

        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->get(route('admin.inscripciones.estudio'))->assertOk()->assertSee('Pérez');
        $this->actingAs($admin)->get(route('admin.inscripciones.ver', $inscripcion))->assertOk()->assertSee($inscripcion->reference);

        $documentos = Document::all();
        $this->assertGreaterThan(0, $documentos->count());

        foreach ($documentos as $documento) {
            // La administración puede abrir cada archivo...
            $this->actingAs($admin)->get(route('documentos.mostrar', $documento))->assertOk();

            // ...y aprobarlo.
            $this->actingAs($admin)->post(route('admin.documentos.aprobar', [$inscripcion, $documento]))->assertSessionHas('status');
        }

        $beca = $inscripcion->scholarships()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.becas.decidir', [$inscripcion, $beca]), ['decision' => 'aprobada'])->assertSessionHas('status');

        $this->assertSame(ScholarshipStatus::Aprobada, $beca->fresh()->status);
        Mail::assertQueued(EstadoDeInscripcionCambiado::class);

        /* ------------------------------ 5. El alumno carga la cuenta y la administración la verifica ------------------------------ */

        $this->actingAs($alumno)->get('/panel')->assertOk();
        $this->actingAs($alumno)->get('/cuenta')->assertOk();

        $cbu = Cbu::generar();
        $this->actingAs($alumno)->postJson('/api/payment-account', [
            'holder' => 'alumno', 'cbu' => $cbu, 'imagen' => UploadedFile::fake()->image('captura.png', 900, 1800),
        ])->assertSuccessful();

        $cuenta = PaymentAccount::firstOrFail();
        $this->actingAs($admin)->get(route('admin.cuentas.ver', $inscripcion))->assertOk();
        $this->actingAs($admin)->post(route('admin.cuentas.verificar', [$inscripcion, $cuenta]))->assertSessionHas('status');
        $this->assertSame(AccountStatus::Verificada, $cuenta->fresh()->status);

        /* ------------------------------ 6. Exportar ------------------------------ */

        $cuentas = $this->actingAs($admin)->get(route('admin.exportar-cuentas.descargar'));
        $cuentas->assertOk();
        $this->assertStringContainsString($cbu, $cuentas->streamedContent());

        $informe = $this->actingAs($admin)->get(route('admin.exportar-inscripciones.descargar'));
        $informe->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $informe->streamedContent(), 'el informe es un .xlsx de verdad (un zip)');

        $this->assertDatabaseHas('audit_logs', ['event' => 'cuentas_exportadas', 'actor_id' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'inscripciones_exportadas', 'actor_id' => $admin->id]);

        /* ------------------------------ 7. Otro alumno no ve nada de lo ajeno ------------------------------ */

        $otro = User::factory()->create();
        $otro->assignRole('member');
        $cualquierDocumento = Document::firstOrFail();

        $this->actingAs($otro)->get(route('documentos.mostrar', $cualquierDocumento))->assertNotFound();
        $this->actingAs($otro)->get(route('admin.inscripciones.ver', $inscripcion))->assertForbidden();
        $this->actingAs($otro)->get(route('admin.exportar-cuentas.descargar'))->assertForbidden();
        $this->actingAs($otro)->getJson('/api/inscription/identity')->assertForbidden();

        // Aunque tenga su propia inscripción abierta, no puede borrar ni ver los archivos de otro alumno.
        $this->actingAs($otro)->post('/inscripciones/study')->assertRedirect(route('inscripcion.identidad'));
        $this->actingAs($otro)->deleteJson('/api/inscription/documents/'.$cualquierDocumento->id)->assertNotFound();
        $this->assertNotNull($cualquierDocumento->fresh(), 'el archivo del otro alumno sigue ahí');
        $this->actingAs($otro)->get(route('documentos.mostrar', $cualquierDocumento))->assertNotFound();
        $this->assertSame(2, Inscription::count());
    }
}
