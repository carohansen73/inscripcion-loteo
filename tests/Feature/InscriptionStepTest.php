<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\Institution;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pantallas de los pasos del formulario (los datos se prueban en Tests\Feature\Api).
 */
class InscriptionStepTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Call::factory()->create();
        $this->user = User::factory()->create();
    }

    private function startInscription(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->study()->create());
    }

    public function test_hace_falta_sesion(): void
    {
        $this->get(route('inscripcion.identidad'))->assertRedirect(route('login'));
    }

    public function test_sin_inscripcion_vuelve_al_panel_con_un_aviso(): void
    {
        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertRedirect(route('panel'))
            ->assertSessionHas('error');
    }

    public function test_con_inscripcion_muestra_el_formulario_apuntando_a_la_api(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertOk()
            ->assertSee('id="identity-form"', false)
            ->assertSee('data-api-url="'.route('api.inscription.identity.show').'"', false)
            ->assertSee('Estado civil')
            ->assertDontSee('Guardar y salir');
    }

    public function test_cada_pantalla_trae_su_seccion_de_documentos(): void
    {
        $this->startInscription();

        foreach (['identidad', 'estudios', 'madre', 'padre', 'extra'] as $paso) {
            $this->actingAs($this->user)->get(route('inscripcion.'.$paso))
                ->assertOk()
                ->assertSee('data-documentos', false)
                // Cada documento tiene su etiqueta de estado (Aprobado verde, Rechazado rojo) a la derecha de la tarjeta.
                ->assertSee('data-etiqueta-estado', false)
                ->assertSee('data-paso="'.$paso.'"', false)
                ->assertSee('data-url-api="'.route('api.documents.index').'"', false);
        }
    }

    public function test_con_estudio_aparece_la_seccion_de_hijos(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertSee('Tus hijos')
            ->assertSee('data-url-api="'.route('api.children.show').'"', false);
    }

    public function test_la_tarjeta_de_cada_hijo_trae_sus_documentos_en_el_mismo_lugar_donde_se_lo_carga(): void
    {
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);
        app(InscriptionService::class)->enroll($this->user, Scholarship::firstWhere('code', 'study'));

        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertOk()
            // Los documentos del hijo están dentro de la tarjeta del hijo y el servidor dice cuáles se piden.
            ->assertSee('data-documentos-hijo', false)
            ->assertSee('data-plantilla-documento-hijo', false)
            ->assertSee('data-url-documentos="'.route('api.documents.index').'"', false)
            ->assertSee('DNI (frente)')
            ->assertSee('DNI (dorso)');
    }

    public function test_con_solo_transporte_no_aparece_la_seccion_de_hijos(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertOk()
            ->assertDontSee('Tus hijos');
    }

    public function test_estudios_exige_sesion_y_una_inscripcion_abierta(): void
    {
        $this->get(route('inscripcion.estudios'))->assertRedirect(route('login'));

        $this->actingAs($this->user)->get(route('inscripcion.estudios'))
            ->assertRedirect(route('panel'))
            ->assertSessionHas('error');
    }

    public function test_estudios_en_estudio_muestra_anio_ciudad_y_el_listado_con_otra(): void
    {
        $this->startInscription();
        Institution::factory()->create(['name' => 'Instituto Belgrano']);
        Institution::factory()->create(['name' => 'Instituto Cerrado', 'is_active' => false]);

        $this->actingAs($this->user)->get(route('inscripcion.estudios'))
            ->assertOk()
            ->assertSee('id="studies-form"', false)
            ->assertSee('data-api-url="'.route('api.inscription.studies.show').'"', false)
            ->assertSee('Año que cursás')
            ->assertSee('Ciudad donde estudiás')
            ->assertSee('Instituto Belgrano')
            ->assertDontSee('Instituto Cerrado')
            ->assertSee('Otra (no está en la lista)');
    }

    public function test_estudios_en_transporte_no_pide_anio_ni_ciudad(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.estudios'))
            ->assertOk()
            ->assertSee('Carrera, curso o taller')
            ->assertDontSee('Año que cursás')
            ->assertDontSee('Ciudad donde estudiás');
    }

    public function test_madre_y_padre_exigen_sesion_y_una_inscripcion_abierta(): void
    {
        foreach (['inscripcion.madre', 'inscripcion.padre'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('login'));
        }

        foreach (['inscripcion.madre', 'inscripcion.padre'] as $ruta) {
            $this->actingAs($this->user)->get(route($ruta))
                ->assertRedirect(route('panel'))
                ->assertSessionHas('error');
        }
    }

    public function test_la_pantalla_de_la_madre_permite_ausencia_y_pide_ingresos(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.madre'))
            ->assertOk()
            ->assertSee('id="family-form"', false)
            ->assertSee('data-api-url="'.route('api.family.show', 'madre').'"', false)
            ->assertSee('Madre o tutora')
            ->assertSee('no la puedo cargar', false)
            ->assertSee('Ingresos mensuales')
            ->assertSee('data-url-siguiente="'.route('inscripcion.padre').'"', false);
    }

    public function test_la_pantalla_del_padre_apunta_a_su_api(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.padre'))
            ->assertOk()
            ->assertSee('data-api-url="'.route('api.family.show', 'padre').'"', false)
            ->assertSee('Padre o tutor');
    }

    public function test_madre_y_padre_no_aparecen_si_solo_pidio_transporte(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.madre'))->assertRedirect(route('panel'));
    }

    public function test_extra_exige_sesion_y_una_inscripcion_abierta(): void
    {
        $this->get(route('inscripcion.extra'))->assertRedirect(route('login'));

        $this->actingAs($this->user)->get(route('inscripcion.extra'))
            ->assertRedirect(route('panel'))
            ->assertSessionHas('error');
    }

    public function test_la_pantalla_extra_pide_vivienda_vehiculo_ocupacion_e_ingresos(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.extra'))
            ->assertOk()
            ->assertSee('id="extra-form"', false)
            ->assertSee('data-api-url="'.route('api.inscription.extra.show').'"', false)
            ->assertSee('Vivienda')
            ->assertSee('Alquila')
            ->assertSee('Propia')
            ->assertSee('¿Tenés vehículo?')
            ->assertSee('Ocupación')
            ->assertSee('Ingresos mensuales');
    }

    public function test_extra_no_existe_si_solo_pidio_transporte(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.extra'))->assertRedirect(route('panel'));
    }

    public function test_el_padre_continua_en_extra(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.padre'))
            ->assertSee('data-url-siguiente="'.route('inscripcion.extra').'"', false);
    }

    public function test_estudios_pide_el_pasaje_solo_si_pidio_transporte(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.estudios'))->assertDontSee('Valor del pasaje');

        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        // Cada beca tiene su formulario: el de Estudio no pide el pasaje y el de Transporte no pide el año.
        $this->withSession(['beca_activa' => 'study'])->actingAs($this->user)->get(route('inscripcion.estudios'))
            ->assertSee('Año que cursás')
            ->assertDontSee('Valor del pasaje');

        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->user)->get(route('inscripcion.estudios'))
            ->assertSee('Valor del pasaje')
            ->assertDontSee('Año que cursás');
    }

    public function test_estudios_de_transporte_pide_el_pasaje(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.estudios'))->assertSee('Valor del pasaje');
    }

    public function test_un_menor_de_transporte_ve_la_pantalla_de_madre_o_padre_con_el_desplegable(): void
    {
        $this->user->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.progenitor'))
            ->assertOk()
            ->assertSee('data-api-url="'.route('api.family.show', 'progenitor').'"', false)
            ->assertSee('¿A quién vas a cargar?')
            ->assertSee('Mi madre o tutora')
            ->assertSee('Mi padre o tutor')
            ->assertDontSee('responsable')
            ->assertDontSee('no la puedo cargar', false)
            ->assertDontSee('Ingresos mensuales');
    }

    public function test_un_mayor_de_transporte_no_tiene_pantalla_de_madre_o_padre(): void
    {
        $this->user->person->update(['birth_date' => '2000-01-01']);
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.progenitor'))
            ->assertRedirect(route('panel'))
            ->assertSessionHas('error');
    }

    public function test_con_estudio_no_hay_la_pantalla_de_transporte(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.progenitor'))->assertRedirect(route('panel'));
    }

    public function test_estudios_continua_en_la_madre(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.estudios'))
            ->assertSee('data-url-siguiente="'.route('inscripcion.madre').'"', false);
    }

    public function test_identidad_continua_en_estudios(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertSee('data-url-siguiente="'.route('inscripcion.estudios').'"', false);
    }

    public function test_el_boton_continuar_del_panel_lleva_al_primer_paso(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('panel'))
            ->assertSee('href="'.route('inscripcion.comenzar', 'study').'"', false);
    }
}
