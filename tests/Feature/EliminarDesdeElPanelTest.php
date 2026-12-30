<?php

namespace Tests\Feature;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\UserRole;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use Database\Seeders\TipoDocumentoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EliminarDesdeElPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Convocatoria $convocatoria;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(TipoDocumentoSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->convocatoria = Convocatoria::factory()->create();
        $this->actingAs($this->admin);
    }

    private function ciudadano(): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole(UserRole::Ciudadano);

        return $usuario;
    }

    /** Con integrante, ingreso, evento y dos documentos (uno ya reemplazado). */
    private function inscripcion(Persona $persona, EstadoInscripcion $estado = EstadoInscripcion::Rechazada): Inscripcion
    {
        $inscripcion = Inscripcion::create([
            'convocatoria_id' => $this->convocatoria->id, 'solicitante_id' => $persona->id,
            'estado' => $estado, 'canal' => CanalInscripcion::Web,
        ]);
        $inscripcion->integrantes()->make(['vinculo' => 'pareja', 'aporta_ingresos' => false])
            ->persona()->associate(Persona::factory()->create())->save();
        $inscripcion->ingresos()->create(['persona_id' => $persona->id, 'tipo' => 'dependencia', 'monto_mensual' => 1000]);
        $inscripcion->eventos()->create(['tipo' => 'estado', 'actor_id' => $this->admin->id]);

        foreach (['a.pdf', 'b.pdf'] as $archivo) {
            Storage::disk('local')->put($archivo, 'x');
            $inscripcion->documentos()->create([
                'tipo_documento_id' => TipoDocumento::value('id'), 'persona_id' => $persona->id, 'disco' => 'local', 'ruta' => $archivo,
                'nombre_original' => $archivo, 'mime' => 'application/pdf', 'tamano_kb' => 1, 'subido_por' => $persona->usuario_id,
            ]);
        }
        $inscripcion->documentos()->first()->delete();

        return $inscripcion;
    }

    public function test_elimina_una_inscripcion_rechazada_con_sus_archivos_y_conserva_al_ciudadano(): void
    {
        $persona = $this->ciudadano()->persona;
        $inscripcion = $this->inscripcion($persona);

        $this->get(route('admin.inscripciones.show', $inscripcion))->assertOk()->assertSee('Eliminar inscripción');
        $this->delete(route('admin.inscripciones.destroy', $inscripcion))->assertRedirect(route('admin.inscripciones.index'));
        $this->get(route('admin.inscripciones.index'))->assertSee("Inscripción #{$inscripcion->id} eliminada.");

        $this->assertModelMissing($inscripcion);
        $this->assertSame(0, Documento::withTrashed()->count());
        Storage::disk('local')->assertMissing(['a.pdf', 'b.pdf']);
        $this->assertModelExists($persona);
        $this->assertSame($this->admin->id, Auditoria::where('evento', 'inscripcion_eliminada')->sole()->actor_id);
    }

    public function test_no_elimina_una_inscripcion_que_no_esta_rechazada(): void
    {
        $inscripcion = $this->inscripcion($this->ciudadano()->persona, EstadoInscripcion::Aceptada);

        $this->get(route('admin.inscripciones.show', $inscripcion))->assertDontSee('Eliminar inscripción');
        $this->delete(route('admin.inscripciones.destroy', $inscripcion))->assertSessionHas('error');

        $this->assertModelExists($inscripcion);
        Storage::disk('local')->assertExists(['a.pdf', 'b.pdf']);
    }

    public function test_elimina_al_ciudadano_con_su_cuenta_y_sus_inscripciones_rechazadas(): void
    {
        $usuario = $this->ciudadano();
        $persona = $usuario->persona;
        $inscripcion = $this->inscripcion($persona);

        $this->get(route('admin.ciudadanos.show', $usuario))->assertOk()->assertSee('Eliminar ciudadano');
        $this->delete(route('admin.ciudadanos.destroy', $usuario))->assertRedirect(route('admin.ciudadanos.index'));
        $this->get(route('admin.ciudadanos.index'))->assertSee('Ciudadano eliminado.');

        $this->assertModelMissing($usuario);
        $this->assertModelMissing($persona);
        $this->assertModelMissing($inscripcion);
        Storage::disk('local')->assertMissing(['a.pdf', 'b.pdf']);
    }

    public function test_elimina_a_un_ciudadano_sin_cuenta(): void
    {
        $persona = Persona::factory()->create();

        $this->get(route('admin.personas.show', $persona))->assertOk()->assertSee('Eliminar ciudadano');
        $this->delete(route('admin.personas.destroy', $persona))->assertSessionHas('status');

        $this->assertModelMissing($persona);
    }

    public function test_no_elimina_al_ciudadano_con_una_inscripcion_en_tramite(): void
    {
        $usuario = $this->ciudadano();
        $this->inscripcion($usuario->persona, EstadoInscripcion::EnRevision);

        $this->delete(route('admin.ciudadanos.destroy', $usuario))->assertSessionHas('error');

        $this->assertModelExists($usuario);
        $this->assertModelExists($usuario->persona);
    }

    public function test_si_es_fiador_de_otro_no_se_borra_nada(): void
    {
        $usuario = $this->ciudadano();
        $propia = $this->inscripcion($usuario->persona);
        $ajena = $this->inscripcion(Persona::factory()->create(), EstadoInscripcion::EnRevision);
        $ajena->update(['garante_id' => $usuario->persona->id]);

        $this->delete(route('admin.ciudadanos.destroy', $usuario))
            ->assertSessionHas('error', fn ($mensaje) => str_contains($mensaje, "#{$ajena->id}"));

        $this->assertModelExists($propia);
        $this->assertModelExists($usuario);
        Storage::disk('local')->assertExists(['a.pdf', 'b.pdf']);
    }

    public function test_no_elimina_cuentas_de_administracion_ni_lo_puede_hacer_un_ciudadano(): void
    {
        $otroAdmin = User::factory()->admin()->create();
        $this->delete(route('admin.ciudadanos.destroy', $otroAdmin))->assertSessionHas('error');
        $this->delete(route('admin.personas.destroy', $otroAdmin->persona))->assertSessionHas('error');
        $this->assertModelExists($otroAdmin);

        $usuario = $this->ciudadano();
        $inscripcion = $this->inscripcion($usuario->persona);
        $this->actingAs($usuario);
        $this->delete(route('admin.inscripciones.destroy', $inscripcion))->assertForbidden();
        $this->delete(route('admin.ciudadanos.destroy', $usuario))->assertForbidden();
        $this->assertModelExists($inscripcion);
    }
}
