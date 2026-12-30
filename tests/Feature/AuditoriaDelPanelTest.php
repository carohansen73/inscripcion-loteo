<?php

namespace Tests\Feature;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\UserRole;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\AsignacionNumeroSorteoService;
use Database\Seeders\TipoDocumentoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditoriaDelPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Inscripcion $inscripcion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->inscripcion = Inscripcion::create([
            'convocatoria_id' => Convocatoria::factory()->create()->id, 'solicitante_id' => Persona::factory()->create()->id,
            'estado' => EstadoInscripcion::EnRevision, 'canal' => CanalInscripcion::Web,
        ]);
        $this->actingAs($this->admin);
    }

    private function registro(string $evento): Auditoria
    {
        $registro = Auditoria::where('evento', $evento)->sole();
        $this->assertSame($this->admin->id, $registro->actor_id);

        return $registro;
    }

    public function test_queda_registrado_el_cambio_de_estado_y_el_numero_de_sorteo(): void
    {
        $this->patch(route('admin.inscripciones.update', $this->inscripcion), ['estado' => 'aceptada', 'mensaje_oficina' => 'texto privado'])->assertSessionHas('status');
        $registro = $this->registro('inscripcion_revisada');
        $this->assertSame(['en_revision', 'aceptada'], [$registro->datos['desde'], $registro->datos['hasta']]);
        $this->assertStringNotContainsString('texto privado', $registro->toJson());

        $this->post(route('admin.inscripciones.asignar-numero', $this->inscripcion))->assertSessionHas('status', 'Número de sorteo asignado: 1');
        $this->assertSame(1, $this->registro('numero_asignado')->datos['numero']);

        // Repetirlo no asigna otro ni duplica el registro.
        $this->post(route('admin.inscripciones.asignar-numero', $this->inscripcion));
        $this->registro('numero_asignado');
    }

    public function test_guardar_sin_cambios_no_deja_registro(): void
    {
        $this->patch(route('admin.inscripciones.update', $this->inscripcion), ['estado' => 'en_revision']);

        $this->assertSame(0, Auditoria::where('evento', 'inscripcion_revisada')->count());
    }

    public function test_si_le_asignan_numero_mientras_se_rechaza_no_queda_rechazada_con_numero(): void
    {
        $this->inscripcion->update(['estado' => EstadoInscripcion::Aceptada]);

        // Se asigna el número justo después de que el pedido de rechazo leyó la inscripción.
        $asignado = false;
        Inscripcion::retrieved(function (Inscripcion $leida) use (&$asignado) {
            if (! $asignado) {
                $asignado = true;
                app(AsignacionNumeroSorteoService::class)->asignar(Inscripcion::find($leida->id), $this->admin);
            }
        });

        $this->patch(route('admin.inscripciones.update', $this->inscripcion), ['estado' => 'rechazada']);

        $this->assertTrue($asignado);
        $final = $this->inscripcion->fresh();
        $this->assertSame(EstadoInscripcion::Rechazada, $final->estado);
        $this->assertNull($final->numero_sorteo);
        $this->assertSame(1, $this->registro('inscripcion_revisada')->datos['numero_quitado']);
    }

    public function test_asignar_numero_a_una_no_aceptada_avisa_en_vez_de_fallar(): void
    {
        $this->post(route('admin.inscripciones.asignar-numero', $this->inscripcion))->assertRedirect()->assertSessionHas('error');

        $this->assertNull($this->inscripcion->fresh()->numero_sorteo);
    }

    public function test_queda_registrada_la_descarga_de_documentos(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('a.pdf', 'x');
        $this->seed(TipoDocumentoSeeder::class);
        $documento = $this->inscripcion->documentos()->create([
            'tipo_documento_id' => TipoDocumento::value('id'), 'persona_id' => $this->inscripcion->solicitante_id, 'disco' => 'local', 'ruta' => 'a.pdf',
            'nombre_original' => 'dni-de-ana.pdf', 'mime' => 'application/pdf', 'tamano_kb' => 1, 'subido_por' => $this->admin->id,
        ]);

        $this->get(route('admin.inscripciones.documentos.descargar', [$this->inscripcion, $documento]))->assertOk();
        $this->assertSame(['documento_id' => $documento->id], $this->registro('documento_descargado')->datos);

        Storage::disk('local')->delete('a.pdf');
        $this->get(route('admin.inscripciones.documentos.descargar', [$this->inscripcion, $documento]))->assertNotFound();
    }

    public function test_queda_registrada_la_convocatoria_y_la_publicacion_del_listado(): void
    {
        $this->actingAs($this->admin = User::factory()->superadmin()->create()); // la convocatoria la maneja solo el superadmin
        $convocatoria = $this->inscripcion->convocatoria;

        $this->patch(route('admin.convocatoria.publicacion', $convocatoria), ['publicar' => 1]);
        $this->patch(route('admin.convocatoria.publicacion', $convocatoria), ['publicar' => 0]);
        $this->patch(route('admin.convocatoria.fechas', $convocatoria), ['apertura' => now()->subDay()->toDateTimeString(), 'cierre' => now()->addDays(9)->toDateTimeString()]);
        $this->patch(route('admin.convocatoria.estado', $convocatoria), ['habilitar' => 0]);
        $this->patch(route('admin.convocatoria.estado', $convocatoria), ['habilitar' => 1]);

        foreach (['listado_publicado', 'listado_ocultado', 'convocatoria_fechas', 'convocatoria_cerrada', 'convocatoria_habilitada'] as $evento) {
            $this->assertSame($convocatoria->id, $this->registro($evento)->sujeto_id);
        }
    }

    public function test_queda_registrada_la_edicion_de_personas_sin_sus_datos(): void
    {
        $persona = $this->inscripcion->solicitante;

        $this->patch(route('admin.personas.update', $persona), ['nombre' => 'Zulema', 'apellido' => $persona->apellido, 'dni' => $persona->dni])->assertSessionHasNoErrors();
        $registro = $this->registro('persona_editada');
        $this->assertContains('nombre', $registro->datos['campos']);
        $this->assertStringNotContainsString('Zulema', $registro->toJson());

        $this->post(route('admin.personas.cuenta', $persona), ['email' => 'zulema@example.com', 'modo' => 'enlace'])->assertSessionHasNoErrors();
        $this->assertSame('enlace', $this->registro('cuenta_creada')->datos['modo']);
    }

    public function test_los_csv_no_llevan_formulas(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole(UserRole::Ciudadano);
        $persona = $usuario->persona;
        $persona->update(['nombre' => '=1+1', 'apellido' => '=HYPERLINK("http://malo")', 'telefono' => '+549123']);
        $this->inscripcion->update(['solicitante_id' => $persona->id]);

        foreach (['admin.inscripciones.exportar', 'admin.ciudadanos.exportar'] as $ruta) {
            $csv = $this->get(route($ruta))->assertOk()->streamedContent();
            $celdas = collect(explode("\n", trim(substr($csv, 3))))->flatMap(fn ($fila) => str_getcsv($fila, ';', '"', ''));

            $this->assertTrue($celdas->contains(fn ($celda) => str_starts_with($celda, "'=")), $ruta);
            $this->assertFalse($celdas->contains(fn ($celda) => $celda !== '' && str_contains('=+-@', $celda[0])), $ruta);
        }
    }
}
