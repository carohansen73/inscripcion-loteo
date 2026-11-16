<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\DocumentOwner;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\ArchivoSeguroService;
use App\Services\AuditoriaService;
use App\Services\GestionDeTiposDeDocumentoService;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Tipos de documento desde el panel: agregar un papel nuevo para poder pedirlo, y cambiar su nombre, formatos y
 * tamaño. Va con el mismo permiso que los requisitos (`gestionar_requisitos`).
 */
class TiposDeDocumentoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([RoleSeeder::class, ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);
    }

    private function conPermiso(): User
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissionTo(UserPermission::GestionarRequisitos->value);

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'name' => 'Certificado de discapacidad',
            'description' => 'Emitido por la junta médica.',
            'owner' => 'inscripcion',
            'formats' => ['pdf', 'jpg'],
            'max_mb' => 4,
        ];
    }

    private function libre(string $nombre = 'Papel sin usar'): DocumentType
    {
        return DocumentType::factory()->ofInscription()->create(['name' => $nombre]);
    }

    /* -------------------------------- Acceso --------------------------------- */

    public function test_sin_sesion_va_al_login(): void
    {
        $tipo = $this->libre();

        $this->get(route('admin.requisitos.tipos.index'))->assertRedirect(route('login'));
        $this->post(route('admin.requisitos.tipos.guardar'))->assertRedirect(route('login'));
        $this->put(route('admin.requisitos.tipos.actualizar', $tipo))->assertRedirect(route('login'));
        $this->delete(route('admin.requisitos.tipos.eliminar', $tipo))->assertRedirect(route('login'));
    }

    public function test_un_alumno_y_un_admin_sin_el_permiso_no_entran_a_nada(): void
    {
        $tipo = $this->libre();

        foreach ([User::factory()->create()->assignRole(UserRole::Member), User::factory()->admin()->create()] as $usuario) {
            $this->actingAs($usuario)->get(route('admin.requisitos.tipos.index'))->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.requisitos.tipos.nuevo'))->assertForbidden();
            $this->actingAs($usuario)->post(route('admin.requisitos.tipos.guardar'), $this->datos())->assertForbidden();
            $this->actingAs($usuario)->get(route('admin.requisitos.tipos.editar', $tipo))->assertForbidden();
            $this->actingAs($usuario)->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos())->assertForbidden();
            $this->actingAs($usuario)->delete(route('admin.requisitos.tipos.eliminar', $tipo))->assertForbidden();
        }

        $this->assertDatabaseHas('document_types', ['id' => $tipo->id]);
        $this->assertDatabaseMissing('document_types', ['name' => 'Certificado de discapacidad']);
    }

    public function test_quien_tiene_el_permiso_de_requisitos_los_maneja(): void
    {
        $this->actingAs($this->conPermiso())->get(route('admin.requisitos.tipos.index'))->assertOk();
        $this->actingAs(User::factory()->superadmin()->create())->get(route('admin.requisitos.tipos.index'))->assertOk();
    }

    /* -------------------------------- Listado -------------------------------- */

    public function test_lista_los_tipos_con_sus_requisitos_y_documentos_subidos(): void
    {
        $dni = DocumentType::where('code', 'dni_front')->firstOrFail();
        Document::factory()->count(3)->create(['document_type_id' => $dni->id]);

        $html = $this->actingAs($this->conPermiso())->get(route('admin.requisitos.tipos.index'))
            ->assertOk()
            ->assertSee('DNI (frente)')
            ->assertSee('Cada año')
            ->assertSee('Una vez (vale para los años siguientes)')
            ->getContent();

        $this->assertSame(DocumentRequirement::where('document_type_id', $dni->id)->count(), app(GestionDeTiposDeDocumentoService::class)->listar()->firstWhere('code', 'dni_front')->requirements_count);
        $this->assertSame(3, app(GestionDeTiposDeDocumentoService::class)->listar()->firstWhere('code', 'dni_front')->documents_count);
        $this->assertStringContainsString('Lo usa el sistema: no se elimina.', $html);
    }

    public function test_solo_ofrece_eliminar_los_que_nadie_pide_ni_subio(): void
    {
        $this->libre('Papel libre');

        $html = $this->actingAs($this->conPermiso())->get(route('admin.requisitos.tipos.index'))->getContent();

        $this->assertSame(1, substr_count($html, 'name="_method" value="DELETE"'));
        $this->assertStringContainsString('Eliminar<span class="sr-only"> Papel libre</span>', $html);
    }

    /* --------------------------------- Agregar --------------------------------- */

    public function test_agrega_un_tipo_con_su_codigo_formatos_y_tamano(): void
    {
        $this->actingAs($this->conPermiso())->post(route('admin.requisitos.tipos.guardar'), $this->datos())
            ->assertRedirect(route('admin.requisitos.tipos.index'))
            ->assertSessionHas('status');

        $tipo = DocumentType::where('name', 'Certificado de discapacidad')->firstOrFail();
        $this->assertSame('certificado_de_discapacidad', $tipo->code);
        $this->assertSame(DocumentOwner::Inscripcion, $tipo->owner);
        $this->assertSame('pdf,jpg,jpeg', $tipo->allowed_formats);
        $this->assertSame(4096, $tipo->max_kb);
        $this->assertSame('Emitido por la junta médica.', $tipo->description);
    }

    public function test_los_formatos_se_guardan_en_el_formato_que_entiende_el_sistema(): void
    {
        $admin = $this->conPermiso();

        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos(['name' => 'Solo foto', 'formats' => ['png', 'jpg']]));
        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos(['name' => 'De todo', 'formats' => ['png', 'jpg', 'pdf']]));

        $this->assertSame('jpg,jpeg,png', DocumentType::where('name', 'Solo foto')->value('allowed_formats'));
        $this->assertSame('pdf,jpg,jpeg,png', DocumentType::where('name', 'De todo')->value('allowed_formats'));
    }

    public function test_el_codigo_no_se_repite(): void
    {
        $admin = $this->conPermiso();

        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos());
        // Otro nombre que arma el mismo código.
        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos(['name' => 'Certificado de discapacidad!']));

        $this->assertSame(
            ['certificado_de_discapacidad', 'certificado_de_discapacidad_2'],
            DocumentType::where('code', 'like', 'certificado_de_discapacidad%')->orderBy('code')->pluck('code')->all(),
        );
    }

    public function test_un_nombre_con_solo_simbolos_igual_recibe_un_codigo(): void
    {
        $this->actingAs($this->conPermiso())->post(route('admin.requisitos.tipos.guardar'), $this->datos(['name' => '???']));

        $this->assertDatabaseHas('document_types', ['name' => '???', 'code' => 'documento']);
    }

    public function test_arregla_los_espacios_del_nombre_y_no_repite_nombres(): void
    {
        $admin = $this->conPermiso();

        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos(['name' => "  Certificado   de \t discapacidad  "]));
        $this->assertDatabaseHas('document_types', ['name' => 'Certificado de discapacidad']);

        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos(['name' => 'CERTIFICADO DE DISCAPACIDAD']))->assertSessionHasErrors('name');
        $this->assertSame(1, DocumentType::where('name', 'Certificado de discapacidad')->count());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function datosInvalidos(): array
    {
        return [
            'sin nombre' => [['name' => ''], 'name'],
            'nombre largo' => [['name' => str_repeat('a', 256)], 'name'],
            'descripcion larga' => [['description' => str_repeat('a', 501)], 'description'],
            'sin cuando se sube' => [['owner' => ''], 'owner'],
            'cuando se sube inventado' => [['owner' => 'nunca'], 'owner'],
            'sin formatos' => [['formats' => []], 'formats'],
            'formato inventado' => [['formats' => ['exe']], 'formats.0'],
            'tamaño cero' => [['max_mb' => 0], 'max_mb'],
            'tamaño enorme' => [['max_mb' => 21], 'max_mb'],
            'tamaño que no es numero' => [['max_mb' => 'grande'], 'max_mb'],
        ];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos(array $cambios, string $campo): void
    {
        $this->actingAs($this->conPermiso())->post(route('admin.requisitos.tipos.guardar'), $this->datos($cambios))->assertSessionHasErrors($campo);

        $this->assertDatabaseMissing('document_types', ['name' => 'Certificado de discapacidad']);
    }

    public function test_un_tipo_nuevo_se_puede_pedir_desde_requisitos(): void
    {
        $admin = $this->conPermiso();
        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos());
        $tipo = DocumentType::where('code', 'certificado_de_discapacidad')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.requisitos.nuevo'))->assertSee('Certificado de discapacidad');

        $this->actingAs($admin)->post(route('admin.requisitos.guardar'), [
            'document_type_id' => $tipo->id, 'lugar' => 'study|alumno|extra', 'is_required' => '0', 'applies_to' => 'siempre',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, DocumentRequirement::where('document_type_id', $tipo->id)->count());
    }

    /* ---------------------------------- Editar ---------------------------------- */

    public function test_la_pantalla_de_editar_muestra_los_datos_y_no_deja_cambiar_cuando_se_sube(): void
    {
        $tipo = DocumentType::factory()->ofInscription()->create(['name' => 'Papel', 'allowed_formats' => 'pdf,jpg,jpeg', 'max_kb' => 3072]);

        $html = $this->actingAs($this->conPermiso())->get(route('admin.requisitos.tipos.editar', $tipo))
            ->assertOk()
            ->assertSee('value="Papel"', false)
            ->assertSee('value="3"', false)
            ->assertSee('Cada año')
            ->assertDontSee('name="owner"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/value="pdf"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/value="jpg"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="png"[^>]*checked/', $html);
    }

    public function test_cambia_nombre_descripcion_formatos_y_tamano(): void
    {
        $tipo = $this->libre('Papel');

        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos(['name' => 'Papel nuevo', 'description' => '', 'formats' => ['png'], 'max_mb' => 8]))
            ->assertRedirect(route('admin.requisitos.tipos.index'))
            ->assertSessionHas('status');

        $tipo->refresh();
        $this->assertSame('Papel nuevo', $tipo->name);
        $this->assertNull($tipo->description);
        $this->assertSame('png', $tipo->allowed_formats);
        $this->assertSame(8192, $tipo->max_kb);
    }

    public function test_cuando_se_sube_y_el_codigo_no_se_cambian_aunque_lleguen(): void
    {
        $tipo = DocumentType::factory()->ofInscription()->create(['name' => 'Papel', 'code' => 'papel']);

        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos(['name' => 'Papel', 'owner' => 'persona', 'code' => 'otro']));

        $tipo->refresh();
        $this->assertSame(DocumentOwner::Inscripcion, $tipo->owner);
        $this->assertSame('papel', $tipo->code);
    }

    public function test_guardar_con_el_mismo_nombre_no_choca_consigo_mismo(): void
    {
        $tipo = $this->libre('Papel');

        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos(['name' => 'Papel']))->assertSessionHasNoErrors();
    }

    public function test_no_se_le_puede_poner_el_nombre_de_otro(): void
    {
        $this->libre('Papel A');
        $b = $this->libre('Papel B');

        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.tipos.actualizar', $b), $this->datos(['name' => 'papel a']))->assertSessionHasErrors('name');
    }

    public function test_los_formatos_elegidos_cambian_lo_que_acepta_la_subida_de_archivos(): void
    {
        Storage::fake('local');
        $tipo = $this->libre('Solo PDF');
        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos(['name' => 'Solo PDF', 'formats' => ['pdf']]));

        $this->expectException(ValidationException::class);

        app(ArchivoSeguroService::class)->guardar(UploadedFile::fake()->image('foto.jpg', 200, 200), $tipo->fresh());
    }

    public function test_un_pdf_que_pasa_el_maximo_elegido_se_rechaza(): void
    {
        Storage::fake('local');
        $tipo = $this->libre('Liviano');
        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos(['name' => 'Liviano', 'formats' => ['pdf'], 'max_mb' => 1]));

        $pdfDeDosMegas = UploadedFile::fake()->createWithContent('grande.pdf', "%PDF-1.4\n".str_repeat('a', 2 * 1024 * 1024)."\n%%EOF");

        $this->expectException(ValidationException::class);

        app(ArchivoSeguroService::class)->guardar($pdfDeDosMegas, $tipo->fresh());
    }

    /* --------------------------------- Eliminar --------------------------------- */

    public function test_elimina_un_tipo_que_nadie_pide_ni_subio(): void
    {
        $tipo = $this->libre();

        $this->actingAs($this->conPermiso())->delete(route('admin.requisitos.tipos.eliminar', $tipo))->assertSessionHas('status');

        $this->assertDatabaseMissing('document_types', ['id' => $tipo->id]);
    }

    public function test_no_elimina_un_tipo_que_algun_requisito_pide(): void
    {
        $tipo = $this->libre();
        DocumentRequirement::factory()->create(['document_type_id' => $tipo->id, 'scholarship_id' => Scholarship::firstWhere('code', 'study')->id]);

        $this->actingAs($this->conPermiso())->delete(route('admin.requisitos.tipos.eliminar', $tipo))->assertSessionHas('error');

        $this->assertDatabaseHas('document_types', ['id' => $tipo->id]);
    }

    public function test_no_elimina_un_tipo_del_que_ya_se_subieron_documentos(): void
    {
        $tipo = $this->libre();
        Document::factory()->create(['document_type_id' => $tipo->id]);

        $this->actingAs($this->conPermiso())->delete(route('admin.requisitos.tipos.eliminar', $tipo))->assertSessionHas('error');

        $this->assertDatabaseHas('document_types', ['id' => $tipo->id]);
    }

    public function test_no_elimina_un_tipo_con_documentos_dados_de_baja(): void
    {
        $tipo = $this->libre();
        Document::factory()->create(['document_type_id' => $tipo->id])->delete();

        $this->actingAs($this->conPermiso())->delete(route('admin.requisitos.tipos.eliminar', $tipo))->assertSessionHas('error');

        $this->assertDatabaseHas('document_types', ['id' => $tipo->id]);
    }

    public function test_no_elimina_los_que_el_sistema_necesita_aunque_no_los_pida_ningun_requisito(): void
    {
        $admin = $this->conPermiso();

        foreach (['cbu_image', 'absent_parent_proof'] as $codigo) {
            $tipo = DocumentType::where('code', $codigo)->firstOrFail();
            DocumentRequirement::where('document_type_id', $tipo->id)->delete();

            $this->actingAs($admin)->delete(route('admin.requisitos.tipos.eliminar', $tipo))->assertSessionHas('error');

            $this->assertDatabaseHas('document_types', ['id' => $tipo->id]);
        }
    }

    /* ------------------------------- Auditoría ------------------------------- */

    public function test_agregar_cambiar_y_eliminar_quedan_en_la_auditoria_y_se_explican(): void
    {
        $admin = $this->conPermiso();

        $this->actingAs($admin)->post(route('admin.requisitos.tipos.guardar'), $this->datos());
        $tipo = DocumentType::where('code', 'certificado_de_discapacidad')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos(['name' => 'Certificado de discapacidad (CUD)', 'formats' => ['pdf'], 'max_mb' => 6]));
        $this->actingAs($admin)->delete(route('admin.requisitos.tipos.eliminar', $tipo));

        $this->assertEquals(
            [AuditEvent::TipoDeDocumentoCreado, AuditEvent::TipoDeDocumentoModificado, AuditEvent::TipoDeDocumentoEliminado],
            AuditLog::orderBy('id')->get()->pluck('event')->all(),
        );
        $this->assertSame($admin->id, AuditLog::first()->actor_id);

        $servicio = app(AuditoriaService::class);
        $frases = AuditLog::orderBy('id')->get()->map(fn (AuditLog $registro) => $servicio->describir($registro))->all();

        $this->assertStringContainsString('Agregó el tipo de documento «Certificado de discapacidad».', $frases[0]);
        $this->assertStringContainsString('Nombre: Certificado de discapacidad → Certificado de discapacidad (CUD)', $frases[1]);
        $this->assertStringContainsString('Formatos: pdf,jpg,jpeg → pdf', $frases[1]);
        $this->assertStringContainsString('Tamaño máximo del PDF (KB): 4096 → 6144', $frases[1]);
        $this->assertSame('Eliminó el tipo de documento «Certificado de discapacidad (CUD)».', $frases[2]);
    }

    public function test_un_cambio_que_no_cambia_nada_no_se_asienta(): void
    {
        $tipo = DocumentType::factory()->ofInscription()->create(['name' => 'Papel', 'description' => null, 'allowed_formats' => 'pdf', 'max_kb' => 2048]);

        $this->actingAs($this->conPermiso())->put(route('admin.requisitos.tipos.actualizar', $tipo), $this->datos(['name' => 'Papel', 'description' => '', 'formats' => ['pdf'], 'max_mb' => 2]));

        $this->assertSame(0, AuditLog::count());
    }
}
