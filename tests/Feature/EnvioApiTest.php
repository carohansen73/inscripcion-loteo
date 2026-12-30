<?php

namespace Tests\Feature;

use App\Enums\Vinculo;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use Database\Seeders\TipoDocumentoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnvioApiTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private Inscripcion $inscripcion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TipoDocumentoSeeder::class);
        $convocatoria = Convocatoria::factory()->create();
        $this->usuario = User::factory()->conDni('30111222')->create();
        $this->usuario->persona->update([
            'cuil' => '20301112225', 'nombre' => 'Juan', 'apellido' => 'Pérez', 'fecha_nacimiento' => '1990-01-01',
            'nacionalidad' => 'Argentina', 'estado_civil' => 'soltero', 'telefono' => '2983111111',
            'calle' => 'Colón', 'numero' => '1', 'localidad' => 'Tres Arroyos',
        ]);
        $this->inscripcion = $this->usuario->persona->inscripciones()->create(['convocatoria_id' => $convocatoria->id]);
    }

    private function documentos(Persona $persona, array $codigos): void
    {
        foreach ($codigos as $codigo) {
            $this->inscripcion->documentos()->create([
                'persona_id' => $persona->id, 'tipo_documento_id' => TipoDocumento::where('codigo', $codigo)->value('id'),
                'disco' => 'local', 'ruta' => 'x', 'nombre_original' => 'x.pdf', 'mime' => 'application/pdf', 'tamano_kb' => 1,
            ]);
        }
    }

    private function completar(): void
    {
        $persona = $this->usuario->persona;
        $fiador = Persona::factory()->create();
        $this->inscripcion->update(['garante_id' => $fiador->id]);

        foreach ([$persona, $fiador] as $quien) {
            $this->inscripcion->ingresos()->create(['persona_id' => $quien->id, 'tipo' => 'dependencia', 'monto_mensual' => 900000, 'antiguedad_meses' => 30]);
            $this->documentos($quien, ['dni_frente', 'dni_dorso', 'certificacion_ingresos']);
        }

        $this->documentos($persona, config('loteo.obligatorios.declaraciones'));
    }

    public function test_no_se_envia_si_falta_algo(): void
    {
        $this->actingAs($this->usuario)->getJson('/api/inscripcion/revision')
            ->assertOk()
            ->assertJsonPath('data.completa', false)
            ->assertJsonPath('data.pasos.fiador.0', 'Cargar los datos de tu fiador.');

        $this->actingAs($this->usuario)->postJson('/api/inscripcion/enviar', ['acepta_pliego' => true])->assertStatus(422);
        $this->assertSame('borrador', $this->inscripcion->refresh()->estado->value);
    }

    public function test_a_los_menores_se_les_pide_alumno_regular_y_excepcion_si_estan_en_otra(): void
    {
        $menor = Persona::factory()->create(['fecha_nacimiento' => now()->subYears(10)]);
        $this->inscripcion->integrantes()->create(['persona_id' => $menor->id, 'vinculo' => Vinculo::cases()[0], 'aporta_ingresos' => false]);

        $faltan = fn () => implode(' ', $this->actingAs($this->usuario)->getJson('/api/inscripcion/revision')->json('data.pasos.grupo-familiar'));

        $this->assertStringContainsString('alumno regular', $faltan());
        $this->assertStringNotContainsString('excepción', $faltan());

        $otro = User::factory()->conDni('28999888')->create();
        $otro->persona->inscripciones()->create(['convocatoria_id' => $this->inscripcion->convocatoria_id])
            ->integrantes()->create(['persona_id' => $menor->id, 'vinculo' => Vinculo::cases()[0], 'aporta_ingresos' => false]);

        $this->assertStringContainsString('excepción', $faltan());

        // Antes de la edad escolar no se pide la constancia.
        $menor->update(['fecha_nacimiento' => now()->subYears(2)]);
        $this->assertStringNotContainsString('alumno regular', $faltan());
    }

    public function test_hay_que_aceptar_el_pliego(): void
    {
        $this->completar();

        $this->actingAs($this->usuario)->postJson('/api/inscripcion/enviar', ['acepta_pliego' => false])
            ->assertStatus(422)->assertJsonValidationErrors(['acepta_pliego']);
    }

    public function test_al_enviar_queda_en_revision_con_numero_y_ya_no_se_modifica(): void
    {
        $this->completar();

        $this->actingAs($this->usuario)->postJson('/api/inscripcion/enviar', ['acepta_pliego' => true])
            ->assertOk()->assertJsonPath('data.numero', 1);

        $this->assertSame('en_revision', $this->inscripcion->refresh()->estado->value);
        $this->assertNotNull($this->inscripcion->fecha_envio);
        $this->assertDatabaseCount('eventos_inscripcion', 1);

        $this->actingAs($this->usuario)->postJson('/api/inscripcion/enviar', ['acepta_pliego' => true])->assertStatus(409);
        $this->actingAs($this->usuario)->putJson('/api/inscripcion/ingresos', ['ingresos' => [['tipo' => 'informal', 'monto_mensual' => '1', 'antiguedad_meses' => '1']]])->assertStatus(409);
        $this->actingAs($this->usuario)->get('/inscripcion/datos')->assertRedirect(route('panel'));
    }
}
