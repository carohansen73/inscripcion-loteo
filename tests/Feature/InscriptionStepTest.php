<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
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
            ->assertSee('Guardar y salir');
    }

    public function test_con_estudio_aparece_la_seccion_de_hijos(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertSee('Tus hijos')
            ->assertSee('data-url-api="'.route('api.children.show').'"', false);
    }

    public function test_con_solo_transporte_no_aparece_la_seccion_de_hijos(): void
    {
        app(InscriptionService::class)->enroll($this->user, Scholarship::factory()->transport()->create());

        $this->actingAs($this->user)->get(route('inscripcion.identidad'))
            ->assertOk()
            ->assertDontSee('Tus hijos');
    }

    public function test_el_boton_continuar_del_panel_lleva_al_primer_paso(): void
    {
        $this->startInscription();

        $this->actingAs($this->user)->get(route('panel'))
            ->assertSee('href="'.route('inscripcion.identidad').'"', false);
    }
}
