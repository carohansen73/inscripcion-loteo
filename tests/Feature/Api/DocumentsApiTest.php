<?php

namespace Tests\Feature\Api;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\DocumentosService;
use App\Services\InscriptionService;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Documentos de la inscripción: qué se pide en cada paso, subida segura, reemplazo y descarga.
 */
class DocumentsApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscription/documents';

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);

        Call::factory()->create();
        $this->usuario = User::factory()->withDni('30111222')->create();
        $this->usuario->person->update(['birth_date' => '2000-01-01']);
    }

    private function pedirBeca(string $codigo, ?User $usuario = null): void
    {
        app(InscriptionService::class)->enroll($usuario ?? $this->usuario, Scholarship::firstWhere('code', $codigo));
    }

    private function inscripcion(?User $usuario = null): Inscription
    {
        return ($usuario ?? $this->usuario)->person->inscriptions()->firstOrFail();
    }

    private function pdf(string $nombre = 'dni.pdf', int $kb = 10): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, "%PDF-1.4\n".str_repeat('a', $kb * 1024)."\n%%EOF");
    }

    /**
     * @return array<string, mixed>
     */
    private function pedidosDe(string $paso): array
    {
        return $this->actingAs($this->usuario)->getJson(self::URL.'?step='.$paso)->assertOk()->json('data');
    }

    private function claveDe(string $paso, string $nombre, ?string $persona = null): string
    {
        $pedido = collect($this->pedidosDe($paso))->first(
            fn ($p) => str_contains($p['name'], $nombre) && ($persona === null || $p['person'] === $persona),
        );

        $this->assertNotNull($pedido, "No se pide «{$nombre}» en el paso {$paso}.");

        return $pedido['key'];
    }

    private function subir(string $clave, ?UploadedFile $archivo = null)
    {
        return $this->actingAs($this->usuario)->postJson(self::URL, ['key' => $clave, 'archivo' => $archivo ?? $this->pdf()]);
    }

    private function agregarFamiliar(HouseholdRelationship $vinculo, ?Person $persona = null): HouseholdMember
    {
        return HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcion()->id,
            'person_id' => ($persona ?? Person::factory()->complete()->create())->id,
            'relationship' => $vinculo,
        ]);
    }

    /* ------------------------------ Acceso ------------------------------ */

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL, [])->assertUnauthorized();
    }

    public function test_sin_inscripcion_responde_403(): void
    {
        $this->actingAs($this->usuario)->getJson(self::URL)->assertForbidden();
    }

    public function test_con_la_beca_en_revision_no_se_puede_subir_ni_sacar(): void
    {
        $this->pedirBeca('study');
        $clave = $this->claveDe('identidad', 'frente');
        $this->subir($clave)->assertCreated();

        $this->inscripcion()->scholarships()->update(['status' => ScholarshipStatus::EnRevision]);

        $this->subir($clave)->assertForbidden();
        $this->actingAs($this->usuario)->deleteJson(self::URL.'/'.Document::firstOrFail()->id)->assertForbidden();
    }

    /* --------------------------- Qué se pide ---------------------------- */

    public function test_estudio_pide_el_dni_en_identidad_y_lo_demas_en_su_paso(): void
    {
        $this->pedirBeca('study');

        $this->assertCount(2, $this->pedidosDe('identidad'));
        $this->assertSame(['identidad'], collect($this->pedidosDe('identidad'))->pluck('step')->unique()->all());

        $estudios = collect($this->pedidosDe('estudios'))->pluck('name')->implode('|');
        $this->assertStringContainsString('Constancia', $estudios);
        $this->assertStringContainsString('Plan de estudios', $estudios);
        $this->assertStringNotContainsString('Materias', $estudios, 'Solo se piden en la renovación.');

        $extra = collect($this->pedidosDe('extra'));
        $this->assertTrue($extra->firstWhere('name', 'Otros documentos')['required'] === false);
    }

    public function test_sin_paso_devuelve_todo_y_un_paso_invalido_es_422(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->usuario)->getJson(self::URL)->assertOk()->assertJsonCount(count(
            collect(['identidad', 'estudios', 'madre', 'padre', 'extra'])->flatMap(fn ($p) => $this->pedidosDe($p))->all(),
        ), 'data');
        $this->actingAs($this->usuario)->getJson(self::URL.'?step=otro')->assertUnprocessable();
    }

    public function test_cada_pedido_trae_el_tipo_de_documento_para_reubicar_el_archivo_elegido(): void
    {
        $this->pedirBeca('study');

        $pedido = $this->pedidosDe('identidad')[0];

        $this->assertSame(DocumentType::where('code', 'dni_front')->value('id'), $pedido['type_id']);
    }

    public function test_los_hijos_cargados_piden_su_dni(): void
    {
        $this->pedirBeca('study');
        $hijo = Person::factory()->complete()->create(['first_name' => 'Lucas', 'last_name' => 'Pérez']);
        $this->agregarFamiliar(HouseholdRelationship::Hijo, $hijo);

        $pedidos = collect($this->pedidosDe('identidad'));

        $this->assertCount(4, $pedidos);
        $this->assertSame(2, $pedidos->where('person', 'Lucas Pérez')->count());
    }

    public function test_la_madre_sin_guardar_aparece_pero_no_se_puede_subir(): void
    {
        $this->pedirBeca('study');

        $pedidos = collect($this->pedidosDe('madre'));

        $this->assertSame(['DNI (frente)', 'DNI (dorso)', 'Recibo de sueldo o jubilación, o negativa de ANSES'], $pedidos->pluck('name')->all());
        $this->assertTrue($pedidos->every(fn ($p) => $p['enabled'] === false));

        $this->subir($pedidos[0]['key'])->assertUnprocessable()->assertJsonValidationErrors('clave');
    }

    public function test_el_nombre_de_la_persona_solo_sale_cuando_aclara_de_quien_es_el_documento(): void
    {
        $this->pedirBeca('study');
        $hijo = Person::factory()->complete()->create(['first_name' => 'Lucas', 'last_name' => 'Pérez']);
        $this->agregarFamiliar(HouseholdRelationship::Hijo, $hijo);
        HouseholdMember::factory()->absent()->create([
            'inscription_id' => $this->inscripcion()->id,
            'relationship' => HouseholdRelationship::Madre,
        ]);

        $identidad = collect($this->pedidosDe('identidad'));

        // El DNI del propio alumno no lleva nombre (es obvio); el de un hijo, sí.
        $this->assertNull($identidad->firstWhere('subject', 'alumno')['person']);
        $this->assertSame('Lucas Pérez', $identidad->firstWhere('subject', 'hijo')['person']);

        // El comprobante de ausencia queda a nombre del alumno, pero tampoco lo muestra.
        $this->assertNull(collect($this->pedidosDe('madre'))->first()['person']);
    }

    public function test_madre_ausente_pide_el_comprobante_en_lugar_de_sus_documentos(): void
    {
        $this->pedirBeca('study');
        HouseholdMember::factory()->absent()->create([
            'inscription_id' => $this->inscripcion()->id,
            'relationship' => HouseholdRelationship::Madre,
        ]);

        $pedidos = collect($this->pedidosDe('madre'));

        $this->assertCount(1, $pedidos);
        $this->assertStringContainsString('inexistencia', $pedidos[0]['name']);
        $this->assertTrue($pedidos[0]['enabled']);
    }

    /** Pide la lista como si el desplegable de ausencia estuviera en ese valor, sin guardar nada. */
    private function pedidosComoSiEstuviera(string $paso, int $ausente): array
    {
        return $this->actingAs($this->usuario)->getJson(self::URL.'?step='.$paso.'&ausente='.$ausente)->assertOk()->json('data');
    }

    public function test_al_elegir_ausente_sin_guardar_se_pide_ya_el_comprobante_en_lugar_de_los_documentos_de_la_madre(): void
    {
        $this->pedirBeca('study');

        // Todavía no se guardó nada de la madre: se piden sus documentos (sin poder subirlos aún).
        $comoPresente = collect($this->pedidosComoSiEstuviera('madre', 0));
        $this->assertCount(3, $comoPresente);
        $this->assertStringNotContainsString('inexistencia', $comoPresente->pluck('name')->implode(' '));

        // Al elegir "no la puedo cargar", cambia en el acto: un solo pedido, el comprobante, obligatorio.
        $comoAusente = collect($this->pedidosComoSiEstuviera('madre', 1));
        $this->assertCount(1, $comoAusente);
        $this->assertStringContainsString('inexistencia', $comoAusente[0]['name']);
        $this->assertTrue($comoAusente[0]['required']);
        $this->assertTrue($comoAusente[0]['enabled']);
    }

    public function test_el_comprobante_tiene_la_misma_clave_antes_y_despues_de_guardar_asi_el_archivo_elegido_antes_se_sube(): void
    {
        $this->pedirBeca('study');

        $claveAntes = $this->pedidosComoSiEstuviera('madre', 1)[0]['key'];

        HouseholdMember::factory()->absent()->create([
            'inscription_id' => $this->inscripcion()->id,
            'relationship' => HouseholdRelationship::Madre,
        ]);

        $this->assertSame($claveAntes, $this->pedidosDe('madre')[0]['key']);
        $this->subir($claveAntes)->assertCreated();
    }

    public function test_lo_que_muestra_el_desplegable_manda_sobre_lo_guardado(): void
    {
        $this->pedirBeca('study');
        $madre = Person::factory()->create();
        HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcion()->id,
            'relationship' => HouseholdRelationship::Madre,
            'person_id' => $madre->id,
        ]);

        // Guardada como presente, y la pantalla ya muestra "ausente": se pide el comprobante.
        $this->assertCount(1, $this->pedidosComoSiEstuviera('madre', 1));
        $this->assertStringContainsString('inexistencia', $this->pedidosComoSiEstuviera('madre', 1)[0]['name']);

        // Sin el parámetro se ve lo guardado: los documentos de la madre.
        $this->assertCount(3, $this->pedidosDe('madre'));
    }

    public function test_el_parametro_ausente_se_ignora_fuera_de_madre_y_padre_y_tiene_que_ser_valido(): void
    {
        $this->pedirBeca('study');

        $this->assertSame($this->pedidosDe('identidad'), $this->pedidosComoSiEstuviera('identidad', 1));

        $this->actingAs($this->usuario)->getJson(self::URL.'?step=madre&ausente=quizas')->assertUnprocessable()->assertJsonValidationErrors('ausente');
    }

    public function test_los_comprobantes_de_madre_y_padre_ausentes_no_se_confunden(): void
    {
        $this->pedirBeca('study');
        foreach ([HouseholdRelationship::Madre, HouseholdRelationship::Padre] as $vinculo) {
            HouseholdMember::factory()->absent()->create(['inscription_id' => $this->inscripcion()->id, 'relationship' => $vinculo]);
        }

        $this->subir($this->claveDe('madre', 'inexistencia'))->assertCreated();

        $this->assertNotNull($this->pedidosDe('madre')[0]['document']);
        $this->assertNull($this->pedidosDe('padre')[0]['document']);
    }

    public function test_transporte_adulto_no_pide_documentos_de_familiares(): void
    {
        $this->pedirBeca('transport');

        $this->assertCount(0, $this->pedidosDe('progenitor'));
        $this->assertCount(0, $this->pedidosDe('madre'));
        $this->assertCount(2, $this->pedidosDe('identidad'));
    }

    public function test_transporte_menor_pide_los_documentos_de_la_madre_o_el_padre_que_eligio(): void
    {
        $this->usuario->person->update(['birth_date' => now()->subYears(16)->format('Y-m-d')]);
        $this->pedirBeca('transport');

        // Todavía no cargó a nadie.
        $this->assertCount(2, $this->pedidosDe('progenitor'));
        $this->assertFalse($this->pedidosDe('progenitor')[0]['enabled']);

        $this->agregarFamiliar(HouseholdRelationship::Padre);

        $pedidos = $this->pedidosDe('progenitor');
        $this->assertCount(2, $pedidos);
        $this->assertSame('padre', $pedidos[0]['subject']);
        $this->assertTrue($pedidos[0]['enabled']);
    }

    public function test_con_las_dos_becas_no_se_pide_dos_veces_lo_mismo(): void
    {
        $this->pedirBeca('transport');
        $this->pedirBeca('study');

        $this->assertCount(2, $this->pedidosDe('identidad'));
        $this->assertCount(0, $this->pedidosDe('progenitor'));
    }

    public function test_una_beca_retirada_no_pide_sus_documentos(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');
        $this->inscripcion()->scholarships()
            ->whereHas('scholarship', fn ($q) => $q->where('code', 'study'))
            ->update(['status' => ScholarshipStatus::Retirada]);

        $this->assertCount(0, $this->pedidosDe('extra'));
    }

    public function test_materias_aprobadas_solo_se_piden_en_la_renovacion(): void
    {
        $this->pedirBeca('study');
        $anterior = Inscription::factory()->create(['applicant_person_id' => $this->usuario->person->id, 'call_id' => Call::factory()->closed()->create(['year' => 2020])->id]);
        $anterior->scholarships()->create(['scholarship_id' => Scholarship::firstWhere('code', 'study')->id])->forceFill(['status' => ScholarshipStatus::Aprobada])->save();

        $nombres = collect($this->pedidosDe('estudios'))->pluck('name')->implode('|');

        $this->assertStringContainsString('Materias aprobadas', $nombres);
        $this->assertStringContainsString('Materias en curso', $nombres);
    }

    /* ------------------------------- Subida ------------------------------ */

    public function test_sube_un_pdf_al_disco_privado_con_nombre_al_azar(): void
    {
        $this->pedirBeca('study');
        $clave = $this->claveDe('identidad', 'frente');

        $this->subir($clave, $this->pdf('Mi DNI personal.pdf'))
            ->assertCreated()
            ->assertJsonPath('data.document.original_name', 'Mi DNI personal.pdf')
            ->assertJsonPath('data.document.status', 'pendiente');

        $documento = Document::firstOrFail();
        $this->assertSame('application/pdf', $documento->mime);
        $this->assertSame($this->usuario->id, $documento->uploaded_by);
        $this->assertSame($this->usuario->person->id, $documento->person_id);
        $this->assertNull($documento->inscription_id, 'El DNI es permanente.');
        // Carpeta por convocatoria y alumno (ID de la persona, no el DNI, que se puede corregir).
        $inscripcion = app(InscriptionService::class)->currentFor($this->usuario);
        $carpeta = 'documentos/'.$inscripcion->call->year.'/'.$this->usuario->person->id;
        $this->assertMatchesRegularExpression('#^'.preg_quote($carpeta, '#').'/[0-9a-f-]{36}\.pdf$#', $documento->path);
        $this->assertStringNotContainsString((string) $this->usuario->person->document_number, $documento->path);
        Storage::disk('local')->assertExists($documento->path);
    }

    public function test_un_documento_anual_queda_atado_a_la_inscripcion(): void
    {
        $this->pedirBeca('study');

        $this->subir($this->claveDe('estudios', 'Constancia'))->assertCreated();

        $documento = Document::firstOrFail();
        $this->assertSame($this->inscripcion()->id, $documento->inscription_id);
        $this->assertSame('inscripcion', $documento->stage->value);
    }

    public function test_la_foto_se_achica_y_se_guarda_como_jpeg(): void
    {
        $this->pedirBeca('study');

        $this->subir($this->claveDe('identidad', 'frente'), UploadedFile::fake()->image('dni.png', 3200, 2000))->assertCreated();

        $documento = Document::firstOrFail();
        $this->assertSame('image/jpeg', $documento->mime);
        $this->assertStringEndsWith('.jpg', $documento->path);

        [$ancho, $alto] = getimagesizefromstring(Storage::disk('local')->get($documento->path));
        $this->assertSame(1600, $ancho);
        $this->assertSame(1000, $alto);
    }

    public function test_una_foto_chica_no_se_agranda(): void
    {
        $this->pedirBeca('study');

        $this->subir($this->claveDe('identidad', 'frente'), UploadedFile::fake()->image('dni.jpg', 800, 600))->assertCreated();

        [$ancho, $alto] = getimagesizefromstring(Storage::disk('local')->get(Document::firstOrFail()->path));
        $this->assertSame([800, 600], [$ancho, $alto]);
    }

    public function test_el_formato_se_valida_por_el_contenido_y_no_por_la_extension(): void
    {
        $this->pedirBeca('study');
        $clave = $this->claveDe('identidad', 'frente');

        $falso = UploadedFile::fake()->createWithContent('dni.pdf', "MZ\x90\x00 esto es un ejecutable");

        $this->subir($clave, $falso)->assertUnprocessable()->assertJsonValidationErrors('archivo');
        $this->assertSame(0, Document::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_respeta_los_formatos_de_cada_documento(): void
    {
        $this->pedirBeca('study');

        // El plan de estudios es solo PDF.
        $this->subir($this->claveDe('estudios', 'Plan de estudios'), UploadedFile::fake()->image('plan.jpg'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('archivo');
    }

    public function test_un_pdf_que_pasa_el_tope_del_tipo_se_rechaza(): void
    {
        $this->pedirBeca('study');
        DocumentType::where('code', 'dni_front')->update(['max_kb' => 50]);

        $this->subir($this->claveDe('identidad', 'frente'), $this->pdf('dni.pdf', 100))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('archivo');
    }

    public function test_una_imagen_corrupta_se_rechaza(): void
    {
        $this->pedirBeca('study');

        // Empieza como PNG pero no se puede decodificar.
        $roto = UploadedFile::fake()->createWithContent('dni.png', "\x89PNG\r\n\x1a\n".str_repeat('x', 200));

        $this->subir($this->claveDe('identidad', 'frente'), $roto)->assertUnprocessable()->assertJsonValidationErrors('archivo');
        $this->assertSame(0, Document::count());
    }

    public function test_subir_de_nuevo_reemplaza_y_borra_el_archivo_anterior(): void
    {
        $this->pedirBeca('study');
        $clave = $this->claveDe('identidad', 'frente');

        $this->subir($clave)->assertCreated();
        $primero = Document::firstOrFail();
        $this->subir($clave, $this->pdf('nuevo.pdf'))->assertCreated();

        $this->assertSame(1, Document::count());
        $this->assertSame(1, Document::withTrashed()->count());
        Storage::disk('local')->assertMissing($primero->path);
        Storage::disk('local')->assertExists(Document::firstOrFail()->path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertSame('nuevo.pdf', $this->pedidosDe('identidad')[0]['document']['original_name']);
    }

    public function test_el_nombre_original_no_arrastra_rutas(): void
    {
        $this->pedirBeca('study');

        $this->subir($this->claveDe('identidad', 'frente'), $this->pdf('..\\..\\secreto.pdf'))->assertCreated();

        $this->assertSame('secreto.pdf', Document::firstOrFail()->original_name);
    }

    public function test_no_se_sube_un_documento_que_no_se_pide(): void
    {
        $this->pedirBeca('study');

        $this->subir('999:alumno:1')->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->subir($this->claveDe('identidad', 'frente'), null)->assertCreated();
        $this->actingAs($this->usuario)->postJson(self::URL, ['key' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('archivo');
    }

    public function test_no_se_puede_subir_a_nombre_de_otra_persona(): void
    {
        $this->pedirBeca('study');
        $ajena = Person::factory()->complete()->create();

        $this->subir('1:alumno:'.$ajena->id)->assertUnprocessable();
        $this->assertSame(0, Document::count());
    }

    public function test_el_documento_de_un_familiar_queda_a_su_nombre(): void
    {
        $this->pedirBeca('study');
        $madre = Person::factory()->complete()->create();
        $this->agregarFamiliar(HouseholdRelationship::Madre, $madre);

        $this->subir($this->claveDe('madre', 'frente'))->assertCreated();

        $documento = Document::firstOrFail();
        $this->assertSame($madre->id, $documento->person_id);
        $this->assertSame('madre', $documento->subject->value);
    }

    public function test_el_dni_ya_subido_no_se_vuelve_a_pedir_en_otra_inscripcion(): void
    {
        $this->pedirBeca('study');
        $this->subir($this->claveDe('identidad', 'frente'))->assertCreated();

        // Mismo documento visto desde otra inscripción de la misma persona (otro año).
        $otra = Inscription::factory()->create(['applicant_person_id' => $this->usuario->person->id, 'call_id' => Call::factory()->closed()->create(['year' => 2020])->id]);

        $pedido = collect(app(DocumentosService::class)->pedidos($otra->load('applicant', 'scholarships')))->first();
        $this->assertNull($pedido, 'Sin becas pedidas en esa inscripción no se pide nada.');

        $this->assertNotNull($this->pedidosDe('identidad')[0]['document']);
    }

    public function test_el_dni_subido_como_madre_o_padre_le_sirve_a_esa_persona_cuando_se_inscribe_ella(): void
    {
        // Su hijo la cargó como madre y subió las fotos de su DNI con ese rol; ahora se inscribe ella.
        foreach (['dni_front', 'dni_back'] as $codigo) {
            Document::factory()->create([
                'document_type_id' => DocumentType::firstWhere('code', $codigo)->id,
                'person_id' => $this->usuario->person->id,
                'inscription_id' => null,
                'subject' => 'madre',
            ]);
        }

        $this->pedirBeca('study');

        $dni = collect($this->pedidosDe('identidad'))->filter(fn ($pedido) => str_contains($pedido['name'], 'DNI'));
        $this->assertCount(2, $dni);
        $this->assertTrue($dni->every(fn ($pedido) => $pedido['document'] !== null), 'no tiene que volver a subir el DNI');
    }

    public function test_un_documento_anual_no_pasa_de_un_ano_al_otro(): void
    {
        $this->pedirBeca('study');
        $clave = $this->claveDe('estudios', 'Constancia');
        $this->subir($clave)->assertCreated();

        $otroAno = Inscription::factory()->create(['call_id' => Call::factory()->closed()->create(['year' => 2020])->id]);
        Document::firstOrFail()->update(['inscription_id' => $otroAno->id]);

        $constancia = collect($this->pedidosDe('estudios'))->firstWhere('key', $clave);
        $this->assertNull($constancia['document']);
    }

    /* ------------------------------ Faltantes ---------------------------- */

    public function test_faltantes_son_los_obligatorios_sin_documento(): void
    {
        $this->pedirBeca('study');
        $servicio = app(DocumentosService::class);

        $antes = $servicio->faltantes($this->inscripcion()->load('applicant', 'scholarships'));
        $this->assertFalse($antes->contains(fn ($p) => $p->tipo->code === 'other'), 'Los opcionales no faltan.');

        $this->subir($this->claveDe('identidad', 'frente'))->assertCreated();

        $despues = $servicio->faltantes($this->inscripcion()->load('applicant', 'scholarships'));
        $this->assertSame($antes->count() - 1, $despues->count());
    }

    /* ------------------------------- Sacar -------------------------------- */

    public function test_se_puede_sacar_un_documento_propio(): void
    {
        $this->pedirBeca('study');
        $this->subir($this->claveDe('extra', 'Otros'))->assertCreated();
        $documento = Document::firstOrFail();

        $this->actingAs($this->usuario)->deleteJson(self::URL.'/'.$documento->id)->assertNoContent();

        $this->assertNull(Document::withTrashed()->find($documento->id));
        Storage::disk('local')->assertMissing($documento->path);
        $this->assertNull(collect($this->pedidosDe('extra'))->firstWhere('name', 'Otros documentos')['document']);
    }

    public function test_no_se_puede_sacar_el_documento_de_otro(): void
    {
        $this->pedirBeca('study');
        $ajeno = Document::factory()->create();

        $this->actingAs($this->usuario)->deleteJson(self::URL.'/'.$ajeno->id)->assertNotFound();
        $this->assertFalse($ajeno->fresh()->trashed());
    }

    /* ------------------------------ Descarga ------------------------------ */

    public function test_el_dueno_descarga_su_documento(): void
    {
        $this->pedirBeca('study');
        $this->subir($this->claveDe('identidad', 'frente'))->assertCreated();
        $documento = Document::firstOrFail();

        $respuesta = $this->actingAs($this->usuario)->get(route('documentos.mostrar', $documento));

        $respuesta->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('application/pdf', $respuesta->headers->get('Content-Type'));
    }

    public function test_el_dueno_descarga_el_documento_de_su_madre(): void
    {
        $this->pedirBeca('study');
        $this->agregarFamiliar(HouseholdRelationship::Madre);
        $this->subir($this->claveDe('madre', 'frente'))->assertCreated();

        $this->actingAs($this->usuario)->get(route('documentos.mostrar', Document::firstOrFail()))->assertOk();
    }

    public function test_otro_alumno_no_puede_descargar_el_documento(): void
    {
        $this->pedirBeca('study');
        $this->subir($this->claveDe('identidad', 'frente'))->assertCreated();
        $documento = Document::firstOrFail();

        $otro = User::factory()->withDni('27999888')->create();
        $this->pedirBeca('study', $otro);

        $this->actingAs($otro)->get(route('documentos.mostrar', $documento))->assertNotFound();
    }

    public function test_sin_sesion_no_se_descarga(): void
    {
        $documento = Document::factory()->create();

        $this->get(route('documentos.mostrar', $documento))->assertRedirect(route('login'));
    }

    public function test_un_documento_reemplazado_ya_no_se_descarga(): void
    {
        $this->pedirBeca('study');
        $clave = $this->claveDe('identidad', 'frente');
        $this->subir($clave)->assertCreated();
        $viejo = Document::firstOrFail();
        $this->subir($clave)->assertCreated();

        $this->actingAs($this->usuario)->get(route('documentos.mostrar', $viejo))->assertNotFound();
    }
}
