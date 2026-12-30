<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\TipoDocumentoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class FormulariosDelPanelTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();

        // Carpeta pública aparte: la prueba no toca los formularios reales.
        $this->withoutVite();
        $this->carpeta = sys_get_temp_dir().'/loteo-'.Str::uuid();
        File::makeDirectory($this->carpeta);
        $this->app->usePublicPath($this->carpeta);

        $this->seed(TipoDocumentoSeeder::class);
        $this->actingAs(User::factory()->admin()->create());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    private function pdf(string $texto = 'uno', string $nombre = 'modelo.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, "%PDF-1.4\n{$texto}\n%%EOF");
    }

    public function test_sube_reemplaza_y_elimina(): void
    {
        $archivo = $this->carpeta.'/formularios/ddjj_inmuebles.pdf';
        $url = route('admin.formularios.store', 'ddjj_inmuebles');

        $this->get(route('admin.inicio'))->assertOk()->assertSee(route('admin.formularios.index'));
        $this->get(route('admin.formularios.index'))->assertOk()->assertSee('0 de 7')->assertDontSee('forma de pago')
            ->assertSeeInOrder(['e) ', 'f) ', 'g) ', 'h) ', 'i) Declaración jurada de fiador', 'j) ', 'k) ']);

        $this->post($url, ['archivo' => $this->pdf()])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->get(route('admin.formularios.index'))->assertSee('1 de 7')->assertSee('formularios/ddjj_inmuebles.pdf');

        $this->post($url, ['archivo' => $this->pdf('dos')])->assertSessionHasNoErrors();
        $this->assertStringContainsString('dos', File::get($archivo));

        $this->delete(route('admin.formularios.destroy', 'ddjj_inmuebles'))->assertSessionHas('status');
        $this->assertFileDoesNotExist($archivo);
        $this->assertDatabaseHas('auditoria', ['evento' => 'formulario_subido']);
        $this->assertDatabaseHas('auditoria', ['evento' => 'formulario_quitado']);
    }

    public function test_solo_acepta_pdf_y_declaraciones(): void
    {
        $url = route('admin.formularios.store', 'ddjj_inmuebles');

        $this->post($url)->assertSessionHasErrors('archivo');

        // Archivo de verdad: el de UploadedFile::fake() deduce el tipo por el nombre, no por el contenido.
        File::put($this->carpeta.'/falso', '<?php echo 1;');
        $falso = new UploadedFile($this->carpeta.'/falso', 'falso.pdf', 'application/pdf', test: true);
        $this->post($url, ['archivo' => $falso])->assertSessionHasErrors('archivo');

        $this->post($url, ['archivo' => $this->pdf(nombre: 'modelo.php')])->assertSessionHasErrors('archivo');
        $this->post(route('admin.formularios.store', 'dni_frente'), ['archivo' => $this->pdf()])->assertNotFound();

        $this->assertDirectoryDoesNotExist($this->carpeta.'/formularios');
    }

    public function test_un_ciudadano_no_entra(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.formularios.index'))->assertForbidden();
        $this->post(route('admin.formularios.store', 'ddjj_inmuebles'), ['archivo' => $this->pdf()])->assertForbidden();
    }
}
