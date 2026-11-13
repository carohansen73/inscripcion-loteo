<?php

namespace Tests\Feature;

use App\Enums\ScholarshipStatus;
use App\Mail\ContactInquiry;
use App\Mail\EstadoDeInscripcionCambiado;
use App\Mail\InscripcionEnviada;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\PaymentAccount;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los mails del sitio: comparten el mismo marco (cabecera, pie, colores) y cada uno dice lo suyo.
 */
class MailsTest extends TestCase
{
    use RefreshDatabase;

    private Inscription $inscripcion;

    private InscriptionScholarship $becaPedida;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ScholarshipSeeder::class);
        Call::factory()->create();

        $usuario = User::factory()->withDni('30111222')->create();
        $usuario->person->update(['first_name' => 'Ana', 'last_name' => 'Pérez']);

        $this->becaPedida = app(InscriptionService::class)->enroll($usuario, Scholarship::firstWhere('code', 'study'));
        $this->inscripcion = $this->becaPedida->inscription;
        $this->inscripcion->forceFill(['reference' => 'BEC-2026-000007', 'submitted_at' => '2026-12-03 10:30:00'])->save();
    }

    private function conEstado(ScholarshipStatus $estado): InscriptionScholarship
    {
        $this->becaPedida->forceFill(['status' => $estado])->save();

        return $this->becaPedida->refresh();
    }

    /* ----------------------------- Marco compartido ----------------------------- */

    public function test_todos_los_mails_usan_el_mismo_marco_con_los_colores_de_la_marca(): void
    {
        $mails = [
            new InscripcionEnviada($this->inscripcion),
            new EstadoDeInscripcionCambiado($this->inscripcion, $this->conEstado(ScholarshipStatus::Aprobada)),
            new ContactInquiry('Ana', 'ana@example.com', '2983555555', 'Hola'),
        ];

        foreach ($mails as $mail) {
            $mail->assertSeeInHtml(config('becas.mails.nombre'));
            $mail->assertSeeInHtml(config('becas.mails.firma').' · '.config('becas.mails.organismo'));
            // Color de la marca (tema becas.css), ya aplicado en línea.
            $mail->assertSeeInHtml('#4f46e5');
            $mail->assertSeeInText(config('becas.mails.firma'));
        }
    }

    /* ------------------------------ Confirmación ------------------------------- */

    public function test_la_confirmacion_trae_el_numero_la_fecha_y_las_becas(): void
    {
        $mail = new InscripcionEnviada($this->inscripcion);

        $mail->assertHasSubject('Recibimos tu inscripción — BEC-2026-000007');
        $mail->assertSeeInHtml('Hola Ana');
        $mail->assertSeeInHtml('BEC-2026-000007');
        $mail->assertSeeInHtml('03/12/2026 10:30');
        $mail->assertSeeInHtml('Beca de Estudio');
        $mail->assertSeeInHtml(route('panel'));
        $mail->assertSeeInText('BEC-2026-000007');
    }

    public function test_la_confirmacion_no_lista_becas_retiradas(): void
    {
        $transporte = app(InscriptionService::class)->enroll($this->inscripcion->applicant->user, Scholarship::firstWhere('code', 'transport'));
        app(InscriptionService::class)->withdraw($this->inscripcion->applicant->user, $transporte);

        $mail = new InscripcionEnviada($this->inscripcion->refresh());

        $mail->assertSeeInHtml('Beca de Estudio');
        $mail->assertDontSeeInHtml('Beca de Transporte');
    }

    public function test_la_confirmacion_va_por_la_cola(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new InscripcionEnviada($this->inscripcion));
    }

    /* --------------------------- Cambio de estado ------------------------------ */

    public function test_cada_estado_tiene_su_titulo_en_el_asunto_y_en_el_mail(): void
    {
        $casos = [
            [ScholarshipStatus::EnRevision, 'Estamos revisando tu inscripción'],
            [ScholarshipStatus::Incompleta, 'Tu inscripción necesita correcciones'],
            [ScholarshipStatus::Aprobada, '¡Tu beca fue aprobada!'],
            [ScholarshipStatus::Rechazada, 'Tu inscripción no fue aprobada'],
            [ScholarshipStatus::Retirada, 'Cambió el estado de tu inscripción'],
        ];

        foreach ($casos as [$estado, $titulo]) {
            $mail = new EstadoDeInscripcionCambiado($this->inscripcion, $this->conEstado($estado));

            $mail->assertHasSubject("Beca de Estudio: {$titulo}");
            $mail->assertSeeInHtml($titulo);
            $mail->assertSeeInHtml('Hola Ana');
            $mail->assertSeeInHtml('BEC-2026-000007');
            $mail->assertSeeInHtml($estado->label());
        }
    }

    public function test_la_observacion_se_muestra_solo_si_hay(): void
    {
        $incompleta = $this->conEstado(ScholarshipStatus::Incompleta);

        $con = new EstadoDeInscripcionCambiado($this->inscripcion, $incompleta, 'Falta el dorso del DNI.');
        $con->assertSeeInHtml('Observación de la Oficina de Becas');
        $con->assertSeeInHtml('Falta el dorso del DNI.');
        $con->assertSeeInText('Falta el dorso del DNI.');

        foreach ([null, '', '   '] as $vacia) {
            (new EstadoDeInscripcionCambiado($this->inscripcion, $incompleta, $vacia))
                ->assertDontSeeInHtml('Observación de la Oficina de Becas');
        }
    }

    public function test_el_mail_de_aprobacion_pide_cargar_la_cuenta_y_aclara_que_es_una_sola(): void
    {
        $mail = new EstadoDeInscripcionCambiado($this->inscripcion, $this->conEstado(ScholarshipStatus::Aprobada));

        $mail->assertSeeInHtml('cargar tu cuenta de cobro');
        $mail->assertSeeInHtml('Es una sola cuenta para todas tus becas aprobadas');
        $mail->assertSeeInHtml('Banco Provincia');
        $mail->assertSeeInHtml('Cargar mi cuenta de cobro');
        $mail->assertSeeInHtml(route('cuenta'));
        $mail->assertSeeInText('Es una sola cuenta para todas tus becas aprobadas');
        $mail->assertSeeInText(route('cuenta'));
    }

    public function test_si_ya_cargo_la_cuenta_el_mail_de_aprobacion_no_se_la_vuelve_a_pedir(): void
    {
        $cuenta = PaymentAccount::factory()->create(['person_id' => $this->inscripcion->applicant_person_id]);
        $this->inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

        $mail = new EstadoDeInscripcionCambiado($this->inscripcion->refresh(), $this->conEstado(ScholarshipStatus::Aprobada));

        $mail->assertSeeInHtml('Ya tenés tu cuenta de cobro cargada');
        $mail->assertDontSeeInHtml('Cargar mi cuenta de cobro');
        $mail->assertDontSeeInHtml(route('cuenta'));
        $mail->assertSeeInHtml(route('panel'));
    }

    public function test_los_otros_estados_no_hablan_de_la_cuenta(): void
    {
        foreach ([ScholarshipStatus::EnRevision, ScholarshipStatus::Incompleta, ScholarshipStatus::Rechazada] as $estado) {
            $mail = new EstadoDeInscripcionCambiado($this->inscripcion, $this->conEstado($estado));

            $mail->assertDontSeeInHtml('cuenta de cobro');
            $mail->assertDontSeeInHtml(route('cuenta'));
        }
    }

    public function test_la_observacion_no_puede_meter_html(): void
    {
        $mail = new EstadoDeInscripcionCambiado(
            $this->inscripcion,
            $this->conEstado(ScholarshipStatus::Incompleta),
            '<script>alert(1)</script>',
        );

        $mail->assertDontSeeInHtml('<script>', false);
    }

    public function test_el_cambio_de_estado_va_por_la_cola(): void
    {
        $this->assertInstanceOf(
            ShouldQueue::class,
            new EstadoDeInscripcionCambiado($this->inscripcion, $this->becaPedida),
        );
    }

    /* -------------------------------- Contacto --------------------------------- */

    public function test_la_consulta_de_contacto_muestra_los_datos_y_el_mensaje(): void
    {
        $mail = new ContactInquiry('Ana Pérez', 'ana@example.com', '2983 55-5555', "Hola.\n¿Hasta cuándo puedo inscribirme?");

        $mail->assertHasSubject('Consulta de becas — Ana Pérez');
        $mail->assertSeeInHtml('Ana Pérez');
        $mail->assertSeeInHtml('ana@example.com');
        $mail->assertSeeInHtml('2983 55-5555');
        $mail->assertSeeInHtml('Hola.');
        $mail->assertSeeInHtml('¿Hasta cuándo puedo inscribirme?');
        $this->assertTrue($mail->hasReplyTo('ana@example.com'));
    }

    public function test_el_mensaje_de_contacto_no_puede_meter_html_ni_formato(): void
    {
        $mail = new ContactInquiry('Ana', 'ana@example.com', '2983555555', '<script>alert(1)</script> <img src=x onerror=alert(1)>');

        $mail->assertDontSeeInHtml('<script>', false);
        $mail->assertDontSeeInHtml('<img src=x', false);
    }
}
