<?php

namespace Tests\Feature;

use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Home pública (sin sesión) y "Mi panel" (con sesión): tarjetas, botones y estados.
 */
class HomePanelTest extends TestCase
{
    use RefreshDatabase;

    private Scholarship $study;

    private Scholarship $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->study = Scholarship::factory()->study()->create();
        $this->transport = Scholarship::factory()->transport()->create();
    }

    /* ----------------------------- Home pública ----------------------------- */

    public function test_la_home_publica_muestra_una_tarjeta_por_beca_activa_y_el_seguimiento(): void
    {
        Call::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Tu futuro', false)
            ->assertSee('Beca estudio')
            ->assertSee('Beca transporte')
            ->assertSee('Seguimiento académico')
            ->assertSee('¿Necesitás ayuda?');
    }

    public function test_las_pantallas_enlazan_el_favicon(): void
    {
        $this->assertFileExists(public_path('favicon.svg'));

        $this->get('/')->assertSee('<link rel="icon" type="image/svg+xml" href="'.asset('favicon.svg').'">', false);
        $this->get('/login')->assertSee('rel="icon"', false);
        $this->get('/pagina-que-no-existe')->assertNotFound()->assertSee('rel="icon"', false);
    }

    public function test_la_home_no_muestra_las_becas_inactivas(): void
    {
        $this->transport->update(['is_active' => false]);

        $this->get('/')
            ->assertSee('Apoyo económico para estudios superiores')
            ->assertDontSee('Subsidio para movilidad al establecimiento');
    }

    public function test_sin_sesion_los_botones_llevan_al_login(): void
    {
        Call::factory()->create();

        $this->get('/')
            ->assertSee('Ingresar para inscribirme')
            ->assertSee('<a href="'.route('login').'"', false)
            ->assertSee('Ingresar')
            ->assertSee('Registrarme');
    }

    public function test_antes_de_abrir_la_convocatoria_el_boton_esta_deshabilitado_y_dice_cuando_abre(): void
    {
        $call = Call::factory()->notOpenYet()->create();

        $this->get('/')
            ->assertSee('Abre el '.$call->opens_at->format('d/m/Y'))
            ->assertDontSee('Ingresar para inscribirme')
            ->assertSee('disabled', false);
    }

    public function test_cerrada_la_convocatoria_dice_cuando_cerro(): void
    {
        $call = Call::factory()->closed()->create();

        $this->get('/')
            ->assertSee('Cerró el '.$call->closes_at->format('d/m/Y'))
            ->assertDontSee('Ingresar para inscribirme');
    }

    public function test_sin_convocatoria_se_avisa(): void
    {
        $this->get('/')->assertOk()->assertSee('Sin convocatoria vigente');
    }

    public function test_el_periodo_sale_de_las_fechas_de_la_convocatoria(): void
    {
        $call = Call::factory()->create();

        $this->get('/')->assertSee($call->opens_at->format('d/m/Y').' — '.$call->closes_at->format('d/m/Y'));
    }

    public function test_la_convocatoria_vigente_es_la_ultima_que_abrio_o_si_no_la_proxima(): void
    {
        Call::factory()->closed()->create(['year' => 2030]);
        $current = Call::factory()->create(['year' => 2031]);
        Call::factory()->notOpenYet()->create(['year' => 2032]);

        $this->assertTrue(Call::current()->is($current));
    }

    public function test_si_ninguna_convocatoria_abrio_se_muestra_la_proxima(): void
    {
        $soon = Call::factory()->notOpenYet()->create(['year' => 2040]);
        Call::factory()->notOpenYet()->create(['year' => 2041, 'opens_at' => now()->addYear(), 'closes_at' => now()->addYears(2)]);

        $this->assertTrue(Call::current()->is($soon));
    }

    /* ------------------------------ Mi panel ------------------------------ */

    public function test_con_sesion_la_raiz_lleva_a_mi_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('panel'));
    }

    public function test_mi_panel_exige_sesion_y_email_verificado(): void
    {
        $this->get('/panel')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->unverified()->create())
            ->get('/panel')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_mi_panel_saluda_y_dice_que_todavia_no_hay_inscripcion(): void
    {
        Call::factory()->create();
        $user = User::factory()->create();
        $user->person->update(['first_name' => 'Ana', 'last_name' => 'Pérez']);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('Mi panel')
            ->assertSee('Hola, Ana Pérez')
            ->assertSee('Todavía no iniciaste tu inscripción')
            ->assertSee('Beca estudio')
            ->assertDontSee('Ingresar para inscribirme')
            ->assertDontSee('Registrarme');
    }

    public function test_mi_panel_antes_de_abrir_dice_cuando_abre(): void
    {
        $call = Call::factory()->notOpenYet()->create();

        $this->actingAs(User::factory()->create())->get('/panel')
            ->assertSee('Abre el '.$call->opens_at->format('d/m/Y'));
    }

    public function test_mi_panel_sin_convocatoria_lo_avisa(): void
    {
        $this->actingAs(User::factory()->create())->get('/panel')
            ->assertSee('Todavía no hay una convocatoria vigente');
    }

    public function test_cada_beca_pedida_muestra_su_estado_y_el_boton_acorde(): void
    {
        $call = Call::factory()->create();
        $user = User::factory()->create();
        $inscription = Inscription::factory()->create([
            'applicant_person_id' => $user->person->id,
            'call_id' => $call->id,
        ]);
        InscriptionScholarship::factory()->for($inscription)->for($this->study)
            ->withStatus(ScholarshipStatus::EnRevision)->create();
        InscriptionScholarship::factory()->for($inscription)->for($this->transport)
            ->withStatus(ScholarshipStatus::Incompleta)->create();

        // El estado lo dice el encabezado de cada tarjeta (título de config/becas.php → aspecto_por_estado).
        $this->actingAs($user)->get('/panel')
            ->assertSee(config('becas.aspecto_por_estado.en_revision.titulo'))
            ->assertSee('Ver estado')
            ->assertSee(config('becas.aspecto_por_estado.incompleta.titulo'))
            ->assertSee('Corregir')
            ->assertSee('Seguí el estado de cada beca');
    }

    public function test_un_borrador_ofrece_continuar(): void
    {
        $call = Call::factory()->create();
        $user = User::factory()->create();
        $inscription = Inscription::factory()->create([
            'applicant_person_id' => $user->person->id,
            'call_id' => $call->id,
        ]);
        InscriptionScholarship::factory()->for($inscription)->for($this->study)->create();

        $this->actingAs($user)->get('/panel')->assertSee('Borrador')->assertSee('Continuar');
    }

    /* ------------------------------ Seguimiento ------------------------------ */

    public function test_el_seguimiento_se_ve_siempre_pero_solo_se_habilita_a_estudio_aprobada(): void
    {
        Call::factory()->followUpOpen()->create();

        $this->actingAs(User::factory()->create())->get('/panel')
            ->assertSee('Seguimiento académico')
            ->assertSee('Disponible para becarios de Estudio aprobados');
    }

    public function test_con_estudio_aprobada_y_la_ventana_abierta_el_seguimiento_no_tiene_aviso(): void
    {
        $call = Call::factory()->followUpOpen()->create();
        $user = $this->userWithStudy($call, ScholarshipStatus::Aprobada);

        $this->actingAs($user)->get('/panel')
            ->assertDontSee('Disponible para becarios de Estudio aprobados')
            ->assertDontSee('Fechas a confirmar')
            ->assertSee('Cargar seguimiento');
    }

    public function test_con_estudio_aprobada_fuera_de_la_ventana_dice_cuando_abre(): void
    {
        $call = Call::factory()->create([
            'follow_up_opens_at' => now()->addMonths(2),
            'follow_up_closes_at' => now()->addMonths(3),
        ]);
        $user = $this->userWithStudy($call, ScholarshipStatus::Aprobada);

        $this->actingAs($user)->get('/panel')
            ->assertSee('Abre el '.$call->follow_up_opens_at->format('d/m/Y'));
    }

    public function test_con_estudio_aprobada_y_sin_fechas_de_seguimiento_dice_que_estan_a_confirmar(): void
    {
        $call = Call::factory()->create();
        $user = $this->userWithStudy($call, ScholarshipStatus::Aprobada);

        $this->actingAs($user)->get('/panel')->assertSee('Fechas a confirmar');
    }

    public function test_con_estudio_en_revision_el_seguimiento_sigue_bloqueado(): void
    {
        $call = Call::factory()->followUpOpen()->create();
        $user = $this->userWithStudy($call, ScholarshipStatus::EnRevision);

        $this->actingAs($user)->get('/panel')
            ->assertSee('Disponible para becarios de Estudio aprobados');
    }

    public function test_el_dashboard_de_breeze_ya_no_existe(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertNotFound();
    }

    private function userWithStudy(Call $call, ScholarshipStatus $status): User
    {
        $user = User::factory()->create();
        $inscription = Inscription::factory()->create([
            'applicant_person_id' => $user->person->id,
            'call_id' => $call->id,
        ]);
        InscriptionScholarship::factory()->for($inscription)->for($this->study)->withStatus($status)->create();

        return $user;
    }
}
