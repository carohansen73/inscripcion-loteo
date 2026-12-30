<?php

namespace Tests\Feature;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListadoDeAprobadosTest extends TestCase
{
    use RefreshDatabase;

    private function inscripcion(Convocatoria $convocatoria, EstadoInscripcion $estado): Inscripcion
    {
        return Inscripcion::create([
            'convocatoria_id' => $convocatoria->id, 'solicitante_id' => Persona::factory()->create()->id,
            'estado' => $estado, 'canal' => CanalInscripcion::Web,
        ])->load('solicitante');
    }

    public function test_descarga_solo_las_aceptadas_con_los_datos_del_pliego(): void
    {
        $convocatoria = Convocatoria::factory()->create();
        $url = route('admin.convocatoria.aprobados', $convocatoria);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.inicio'))->assertOk()->assertSee($url);
        $this->from(route('admin.inicio'))->get($url)->assertRedirect(route('admin.inicio'));
        $this->get(route('admin.inicio'))->assertSee('Todavía no hay inscripciones aceptadas para descargar.');

        $aceptada = $this->inscripcion($convocatoria, EstadoInscripcion::Aceptada);
        $rechazada = $this->inscripcion($convocatoria, EstadoInscripcion::Rechazada);

        $datos = null;
        view()->composer('admin.inscripciones.aprobados-pdf', function ($vista) use (&$datos) {
            $datos = $vista->getData();
        });

        $respuesta = $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
        $this->assertDatabaseHas('auditoria', ['evento' => 'listado_aprobados_descargado', 'sujeto_id' => $convocatoria->id]);

        $this->view('admin.inscripciones.aprobados-pdf', $datos)
            ->assertSeeInOrder(['N.° de inscripción', 'Apellido', 'Nombre', 'DNI', $aceptada->id, $aceptada->solicitante->apellido, $aceptada->solicitante->nombre, $aceptada->solicitante->dni])
            ->assertDontSee($rechazada->solicitante->dni);

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_las_otras_descargas_quedan_en_la_auditoria_sin_el_texto_buscado(): void
    {
        $inscripcion = $this->inscripcion(Convocatoria::factory()->create(), EstadoInscripcion::Aceptada);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get(route('admin.inscripciones.exportar', ['q' => '12345678']))->assertOk();
        $this->get(route('admin.ciudadanos.exportar', ['q' => '12345678']))->assertOk();
        $this->get(route('admin.inscripciones.pdf', $inscripcion))->assertOk();

        $registros = Auditoria::where('actor_id', $admin->id)->get();
        $this->assertSame(['inscripciones_exportadas', 'ciudadanos_exportados', 'planilla_descargada'], $registros->pluck('evento')->all());
        $this->assertStringNotContainsString('12345678', $registros->toJson());
    }
}
