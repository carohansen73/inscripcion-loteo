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

    public function test_estudio_tiene_cinco_pasos(): void
    {
        $this->pedirBeca('study');

        $this->assertSame(['identidad', 'estudios', 'madre', 'padre', 'extra'], $this->clavesDePasos());
    }

    public function test_transporte_tiene_tres_pasos(): void
    {
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios', 'responsable'], $this->clavesDePasos());
    }

    public function test_transporte_con_un_alumno_mayor_de_edad_no_tiene_paso_de_responsable(): void
    {
        $this->usuario->person->update(['birth_date' => '2000-01-01']);
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios'], $this->clavesDePasos());
    }

    public function test_transporte_con_un_alumno_menor_de_edad_tiene_paso_de_responsable(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios', 'responsable'], $this->clavesDePasos());
    }

    public function test_un_alumno_mayor_con_las_dos_becas_sigue_cargando_madre_y_padre(): void
    {
        $this->usuario->person->update(['birth_date' => '2000-01-01']);
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->assertSame(['identidad', 'estudios', 'madre', 'padre', 'extra'], $this->clavesDePasos());
    }

    public function test_con_las_dos_becas_rigen_los_pasos_de_estudio(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $this->assertCount(5, $this->clavesDePasos());
    }

    public function test_una_beca_retirada_no_cuenta_para_los_pasos(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');

        $inscripcion = app(InscriptionService::class)->currentFor($this->usuario);
        $estudio = $inscripcion->scholarships->first(fn ($pedida) => $pedida->scholarship->code === 'study');
        app(InscriptionService::class)->withdraw($this->usuario, $estudio);

        $this->assertSame(['identidad', 'estudios', 'responsable'], $this->clavesDePasos());
    }

    public function test_la_pantalla_muestra_el_progreso_y_los_botones(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->get(route('inscripcion.identidad'))
            ->assertOk()
            ->assertSee('Paso 1 de 5')
            ->assertSee('Madre o tutora')
            ->assertSee('Guardar y continuar')
            ->assertSee('Guardar y salir');
    }

    public function test_sin_pantalla_siguiente_guardar_y_continuar_lleva_a_mi_panel(): void
    {
        $this->pedirBeca('study');

        // "Extra" es el último paso de Estudio: no hay siguiente. Cuando se agregue el resumen y el envío, cambiar esto.
        $this->actingAs($this->usuario)->get(route('inscripcion.extra'))
            ->assertSee('data-url-siguiente="'.route('panel').'"', false)
            ->assertSee('data-url-salida="'.route('panel').'"', false);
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

        $respuesta = $this->actingAs($this->usuario)->get(route('inscripcion.identidad'));

        $respuesta->assertSee('action="'.route('inscripciones.destroy', 'study').'"', false)
            ->assertSee('action="'.route('inscripciones.destroy', 'transport').'"', false)
            ->assertSee('Darme de baja de la');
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
