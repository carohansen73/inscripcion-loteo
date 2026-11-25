<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\InscriptionService;
use App\Services\PasosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El marco de los pasos del formulario: progreso, a dónde lleva "Guardar y continuar" y las bajas.
 */
class MarcoDePasosTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Call::factory()->create();
        $this->usuario = User::factory()->create();
    }

    private function pedirBeca(string $tipo): void
    {
        $beca = Scholarship::firstWhere('code', $tipo) ?? Scholarship::factory()->$tipo()->create();

        app(InscriptionService::class)->enroll($this->usuario, $beca);
    }

    /** @return list<string> */
    private function clavesDePasos(): array
    {
        $inscripcion = app(InscriptionService::class)->currentFor($this->usuario);

        return array_map(fn ($paso) => $paso->clave, app(PasosService::class)->pasosDe($inscripcion));
    }

    public function test_estudio_tiene_seis_pasos_con_el_de_revisar(): void
    {
        $this->pedirBeca('study');

        $this->assertSame(['identidad', 'estudios', 'madre', 'padre', 'extra', 'revisar'], $this->clavesDePasos());
    }

    public function test_transporte_tiene_cuatro_pasos_con_el_de_revisar(): void
    {
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios', 'progenitor', 'revisar'], $this->clavesDePasos());
    }

    public function test_transporte_con_un_alumno_mayor_de_edad_no_tiene_paso_de_madre_o_padre(): void
    {
        $this->usuario->person->update(['birth_date' => '2000-01-01']);
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios', 'revisar'], $this->clavesDePasos());
    }

    public function test_transporte_con_un_alumno_menor_de_edad_tiene_paso_de_madre_o_padre(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios', 'progenitor', 'revisar'], $this->clavesDePasos());
    }

    public function test_un_alumno_mayor_con_las_dos_becas_sigue_cargando_madre_y_padre(): void
    {
        $this->usuario->person->update(['birth_date' => '2000-01-01']);
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios', 'madre', 'padre', 'extra', 'revisar'], $this->clavesDePasos());
    }

    public function test_con_las_dos_becas_rigen_los_pasos_de_estudio(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->assertCount(6, $this->clavesDePasos());
    }

    public function test_una_beca_retirada_no_cuenta_para_los_pasos(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $inscripcion = app(InscriptionService::class)->currentFor($this->usuario);
        $estudio = $inscripcion->scholarships->first(fn ($pedida) => $pedida->scholarship->code === 'study');
        app(InscriptionService::class)->withdraw($this->usuario, $estudio);

        $this->assertSame(['identidad', 'estudios', 'progenitor', 'revisar'], $this->clavesDePasos());
    }

    public function test_la_pantalla_muestra_el_progreso_y_los_botones(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->get(route('inscripcion.identidad'))
            ->assertOk()
            ->assertSee('Paso 1 de 6')
            ->assertSee('Madre o tutora')
            ->assertSee('Guardar y continuar')
            ->assertDontSee('Guardar y salir')
            ->assertSee('Volver a Mi panel');
    }

    public function test_el_ultimo_paso_de_datos_continua_en_revisar_y_enviar(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->get(route('inscripcion.extra'))
            ->assertSee('data-url-siguiente="'.route('inscripcion.revisar').'"', false);
    }

    public function test_identidad_continua_en_estudios_y_estudios_vuelve_a_enlazar_con_identidad(): void
    {
        $this->pedirBeca('study');

        $pasos = app(PasosService::class)->pasosDe(app(InscriptionService::class)->currentFor($this->usuario));

        $this->assertSame(route('inscripcion.identidad'), $pasos[0]->url);
        $this->assertSame(route('inscripcion.estudios'), $pasos[1]->url);
    }

    public function test_ofrece_darse_de_baja_de_cada_beca_pedida(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        // Cada beca tiene su formulario: en cada uno se ofrece darse de baja de esa beca.
        $this->withSession(['beca_activa' => 'study'])->actingAs($this->usuario)->get(route('inscripcion.identidad'))
            ->assertSee('action="'.route('inscripciones.destroy', 'study').'"', false)
            ->assertDontSee('action="'.route('inscripciones.destroy', 'transport').'"', false)
            ->assertSee('Darme de baja de la');

        $this->withSession(['beca_activa' => 'transport'])->actingAs($this->usuario)->get(route('inscripcion.identidad'))
            ->assertSee('action="'.route('inscripciones.destroy', 'transport').'"', false)
            ->assertDontSee('action="'.route('inscripciones.destroy', 'study').'"', false)
            ->assertSee('Becas Tres Arroyos · Beca de Transporte');
    }

    public function test_darse_de_baja_desde_un_paso_usa_el_mismo_camino_que_el_panel(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)
            ->delete(route('inscripciones.destroy', 'study'))
            ->assertRedirect(route('panel'));

        $this->actingAs($this->usuario)->get(route('inscripcion.identidad'))
            ->assertRedirect(route('panel'));
    }
}
