<?php

namespace Tests\Feature;

use App\Models\FileType;
use App\Models\RequiredFile;
use App\Models\Scholarship;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

/**
 * Los datos base que necesita el sitio para funcionar. Usa truncado porque los
 * seeders referencian ids fijos (ver "seeders sin ids fijos" en ESTADO.md).
 */
class SeedersTest extends TestCase
{
    use DatabaseTruncation;

    public function test_los_seeders_cargan_becas_tipos_de_archivo_y_archivos_requeridos(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['E', 'T'], Scholarship::orderBy('id')->pluck('code')->all());
        $this->assertSame(11, FileType::count());
        $this->assertSame(15, RequiredFile::count());
    }

    public function test_cada_archivo_requerido_apunta_a_una_beca_y_a_un_tipo_existentes(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (RequiredFile::with(['scholarship', 'fileType'])->get() as $required) {
            $this->assertNotNull($required->scholarship, "required_files #{$required->id} sin beca");
            $this->assertNotNull($required->fileType, "required_files #{$required->id} sin tipo de archivo");
        }
    }

    public function test_la_beca_de_estudio_pide_documentos_en_los_pasos_2_a_5(): void
    {
        $this->seed(DatabaseSeeder::class);

        $steps = RequiredFile::where('scholarship_id', 1)->where('period', 'inicial')
            ->distinct()->orderBy('step')->pluck('step')->all();

        $this->assertSame([2, 3, 4, 5], $steps);
    }
}
