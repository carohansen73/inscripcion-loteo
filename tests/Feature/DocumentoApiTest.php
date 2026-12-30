<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\User;
use Database\Seeders\TipoDocumentoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentoApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscripcion/documentos';

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(TipoDocumentoSeeder::class);
        $convocatoria = Convocatoria::factory()->create();
        $this->usuario = User::factory()->conDni('30111222')->create();
        $this->usuario->persona->inscripciones()->create(['convocatoria_id' => $convocatoria->id]);
    }

    private function pdf(string $contenido = ''): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('escaneo.pdf', "%PDF-1.4\n".$contenido."\n%%EOF");
    }

    private function subir(UploadedFile $archivo, string $tipo = 'ddjj_ingresos', string $de = 'solicitante')
    {
        return $this->actingAs($this->usuario)->post(self::URL, compact('tipo', 'de', 'archivo'), ['Accept' => 'application/json']);
    }

    public function test_guarda_en_el_disco_privado_con_nombre_al_azar_y_se_puede_quitar(): void
    {
        $id = $this->subir($this->pdf())->assertCreated()->json('data.id');
        $documento = Documento::findOrFail($id);

        Storage::disk('local')->assertExists($documento->ruta);
        $this->assertStringNotContainsString('escaneo', $documento->ruta);

        $this->actingAs($this->usuario)->get(route('documentos.ver', $id))->assertOk()->assertDownload();
        $this->actingAs($this->usuario)->deleteJson(self::URL.'/'.$id)->assertNoContent();

        Storage::disk('local')->assertMissing($documento->ruta);
        $this->assertDatabaseCount('documentos', 0);
    }

    public function test_las_fotos_se_vuelven_a_codificar_como_jpg(): void
    {
        $this->subir(UploadedFile::fake()->image('dni.png', 2400, 1800), 'dni_frente')->assertCreated();

        $documento = Documento::sole();
        $this->assertSame('image/jpeg', $documento->mime);
        $this->assertStringEndsWith('.jpg', $documento->ruta);
    }

    public function test_rechaza_lo_que_no_es_lo_que_dice_ser_y_los_pdf_con_programas(): void
    {
        $falso = UploadedFile::fake()->createWithContent('factura.pdf', 'esto es texto, no un PDF');

        $this->subir($falso)->assertStatus(422)->assertJsonValidationErrors(['archivo']);
        $this->subir($this->pdf('<< /S /JavaScript >>'))->assertStatus(422);
        $this->subir(UploadedFile::fake()->image('foto.jpg'))->assertStatus(422); // las declaraciones son solo PDF

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_respeta_que_documentos_van_para_cada_persona_y_cuantos(): void
    {
        $this->subir($this->pdf(), 'ddjj_ingresos', 'garante')->assertStatus(422)->assertJsonValidationErrors(['tipo']);
        $this->subir($this->pdf(), 'certificacion_ingresos', 'garante')->assertStatus(422); // todavía no hay fiador
        $this->subir($this->pdf())->assertCreated();
        $this->subir($this->pdf())->assertStatus(422);
    }

    public function test_otra_persona_no_puede_ver_ni_quitar_el_archivo(): void
    {
        $id = $this->subir($this->pdf())->json('data.id');

        $otro = User::factory()->conDni('28999888')->create();
        $otro->persona->inscripciones()->create(['convocatoria_id' => Convocatoria::vigente()->id]);

        $this->actingAs($otro)->get(route('documentos.ver', $id))->assertNotFound();
        $this->actingAs($otro)->deleteJson(self::URL.'/'.$id)->assertNotFound();
        $this->assertDatabaseCount('documentos', 1);
    }

    public function test_sin_sesion_no_hay_acceso(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }
}
