<?php

namespace Tests\Feature\Api;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\HouseholdMember;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\IdentificacionDePersonasService;
use App\Services\InscriptionService;
use Database\Seeders\DocumentRequirementSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Hijos del alumno: GET y PUT /api/inscription/children (solo Estudio, sin tope).
 */
class ChildrenApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/inscription/children';

    private User $alumno;

    protected function setUp(): void
    {
        parent::setUp();

        Call::factory()->create();
        $this->alumno = User::factory()->withDni('30111222')->create();
    }

    /** El alumno pide una beca y queda con la inscripción en borrador. */
    private function pedirBeca(string $codigo, ?User $usuario = null): void
    {
        $beca = Scholarship::firstWhere('code', $codigo)
            ?? Scholarship::factory()->{$codigo === 'study' ? 'study' : 'transport'}()->create();

        app(InscriptionService::class)->enroll($usuario ?? $this->alumno, $beca);
    }

    /**
     * Datos de un hijo para enviar; con `$cambios` se pisa lo que haga falta.
     *
     * @return array<string, string>
     */
    private function hijo(string $dni, array $cambios = []): array
    {
        return [
            'dni' => $dni,
            'nombre' => 'Lucas',
            'apellido' => 'Pérez',
            'fecha_nacimiento' => '2015-03-20',
            ...$cambios,
        ];
    }

    private function guardar(array $hijos, ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? $this->alumno)->putJson(self::URL, ['hijos' => $hijos]);
    }

    private function inscripcionDelAlumno()
    {
        return $this->alumno->person->inscriptions()->firstOrFail();
    }

    /* ------------------------------- Quién puede ------------------------------- */

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->putJson(self::URL, ['hijos' => []])->assertUnauthorized();
    }

    public function test_sin_inscripcion_responde_403(): void
    {
        $this->actingAs($this->alumno)->getJson(self::URL)->assertForbidden();
        $this->guardar([$this->hijo('50111222')])->assertForbidden();
    }

    public function test_con_la_beca_de_transporte_no_se_cargan_hijos(): void
    {
        $this->pedirBeca('transport');

        $this->actingAs($this->alumno)->getJson(self::URL)->assertForbidden();
        $this->guardar([$this->hijo('50111222')])->assertForbidden();

        $this->assertSame(0, HouseholdMember::count());
    }

    public function test_con_estudio_se_pueden_cargar_hijos(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->alumno)->getJson(self::URL)->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_si_pidio_las_dos_becas_se_cargan_hijos(): void
    {
        $this->pedirBeca('transport');
        $this->pedirBeca('study');

        $this->guardar([$this->hijo('50111222')])->assertOk();
    }

    public function test_si_retiro_estudio_ya_no_se_cargan_hijos(): void
    {
        $this->pedirBeca('study');
        $this->pedirBeca('transport');
        $this->inscripcionDelAlumno()->scholarships()
            ->whereHas('scholarship', fn ($q) => $q->where('code', 'study'))
            ->update(['status' => ScholarshipStatus::Retirada]);

        $this->guardar([$this->hijo('50111222')])->assertForbidden();
    }

    public function test_no_se_puede_con_la_inscripcion_en_revision(): void
    {
        $this->pedirBeca('study');
        $this->inscripcionDelAlumno()->scholarships()->update(['status' => ScholarshipStatus::EnRevision]);

        $this->guardar([$this->hijo('50111222')])->assertForbidden();
    }

    /* ------------------------------- Guardar ------------------------------- */

    public function test_cada_hijo_vuelve_con_los_documentos_que_se_le_piden_y_el_archivo_si_ya_se_subio(): void
    {
        $this->seed([ScholarshipSeeder::class, DocumentTypeSeeder::class, DocumentRequirementSeeder::class]);
        Storage::fake('local');
        $this->pedirBeca('study');

        $respuesta = $this->guardar([$this->hijo('50111222'), $this->hijo('50111333', ['nombre' => 'Mía'])])->assertOk();

        $hijo = $respuesta->json('data.0');
        $otro = $respuesta->json('data.1');

        // A cada hijo se le piden el frente y el dorso del DNI, todavía sin archivo.
        $this->assertSame(['DNI (frente)', 'DNI (dorso)'], array_column($hijo['documentos'], 'name'));
        $this->assertSame([null, null], array_column($hijo['documentos'], 'document'));
        $this->assertSame($hijo['id'], (int) explode(':', $hijo['documentos'][0]['key'])[2]);

        // Se sube el frente del primer hijo: vuelve en su lista y no en la del otro.
        $archivo = UploadedFile::fake()->createWithContent('frente.pdf', "%PDF-1.4\n".str_repeat('a', 1024)."\n%%EOF");
        $this->actingAs($this->alumno)->postJson('/api/inscription/documents', ['key' => $hijo['documentos'][0]['key'], 'archivo' => $archivo])->assertCreated();

        $lista = $this->actingAs($this->alumno)->getJson(self::URL)->assertOk()->json('data');

        $this->assertSame('frente.pdf', $lista[0]['documentos'][0]['document']['original_name']);
        $this->assertNull($lista[0]['documentos'][1]['document']);
        $this->assertNull($lista[1]['documentos'][0]['document']);
        $this->assertSame($otro['id'], $lista[1]['id']);
    }

    public function test_guarda_un_hijo_y_lo_devuelve(): void
    {
        $this->pedirBeca('study');

        $respuesta = $this->guardar([$this->hijo('50.111.222')]);

        $persona = Person::where('document_number', '50111222')->firstOrFail();

        $respuesta->assertOk()
            ->assertExactJson(['data' => [[
                'id' => $persona->id,
                'dni' => '50111222',
                'nombre' => 'Lucas',
                'apellido' => 'Pérez',
                'fecha_nacimiento' => '2015-03-20',
                'documentos' => [],
            ]]]);

        $this->assertSame('Lucas', $persona->first_name);

        $vinculo = $this->inscripcionDelAlumno()->householdMembers()->sole();
        $this->assertSame($persona->id, $vinculo->person_id);
        $this->assertSame(HouseholdRelationship::Hijo, $vinculo->relationship);
    }

    public function test_no_hay_tope_de_hijos(): void
    {
        $this->pedirBeca('study');

        $hijos = array_map(fn ($numero) => $this->hijo("5011122{$numero}"), range(0, 7));

        $this->guardar($hijos)->assertOk()->assertJsonCount(8, 'data');

        $this->assertSame(8, $this->inscripcionDelAlumno()->householdMembers()->count());
    }

    public function test_guardar_de_nuevo_la_misma_lista_no_duplica_nada(): void
    {
        $this->pedirBeca('study');

        $this->guardar([$this->hijo('50111222')])->assertOk();
        $this->guardar([$this->hijo('50111222')])->assertOk();

        $this->assertSame(1, Person::where('document_number', '50111222')->count());
        $this->assertSame(1, HouseholdMember::count());
    }

    public function test_agregar_un_hijo_mantiene_los_anteriores(): void
    {
        $this->pedirBeca('study');

        $this->guardar([$this->hijo('50111222')])->assertOk();
        $this->guardar([$this->hijo('50111222'), $this->hijo('50111333', ['nombre' => 'Sofía'])])
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_quitar_un_hijo_borra_el_vinculo_pero_no_la_persona(): void
    {
        $this->pedirBeca('study');
        $this->guardar([$this->hijo('50111222'), $this->hijo('50111333')])->assertOk();

        $this->guardar([$this->hijo('50111333')])->assertOk()->assertJsonCount(1, 'data');

        $this->assertSame(1, $this->inscripcionDelAlumno()->householdMembers()->count());
        $this->assertNotNull(Person::where('document_number', '50111222')->first());
    }

    public function test_una_lista_vacia_quita_todos_los_hijos(): void
    {
        $this->pedirBeca('study');
        $this->guardar([$this->hijo('50111222')])->assertOk();

        $this->guardar([])->assertOk()->assertExactJson(['data' => []]);

        $this->assertSame(0, HouseholdMember::count());
    }

    public function test_quitar_hijos_no_toca_a_la_madre_ni_al_padre(): void
    {
        $this->pedirBeca('study');
        $madre = HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcionDelAlumno()->id,
            'relationship' => HouseholdRelationship::Madre,
        ]);
        $this->guardar([$this->hijo('50111222')])->assertOk();

        $this->guardar([])->assertOk();

        $this->assertNotNull(HouseholdMember::find($madre->id));
    }

    public function test_si_el_hijo_ya_existe_se_reutiliza_y_no_se_le_pisan_los_datos(): void
    {
        $this->pedirBeca('study');
        $existente = Person::factory()->create([
            'document_number' => '50111222',
            'first_name' => 'Nombre Original',
            'last_name' => 'Apellido Original',
            'birth_date' => '2010-01-01',
        ]);

        $this->guardar([$this->hijo('50111222', ['nombre' => 'Otro', 'apellido' => 'Distinto', 'fecha_nacimiento' => '2010-01-01'])])->assertOk();

        $this->assertSame(1, Person::where('document_number', '50111222')->count());
        $existente->refresh();
        $this->assertSame('Nombre Original', $existente->first_name);
        $this->assertSame('2010-01-01', $existente->birth_date->format('Y-m-d'));
        $this->assertSame($existente->id, $this->inscripcionDelAlumno()->householdMembers()->sole()->person_id);
    }

    public function test_si_el_hijo_ya_existe_la_fecha_de_nacimiento_tiene_que_coincidir(): void
    {
        $this->pedirBeca('study');
        $existente = Person::factory()->create([
            'document_number' => '50111222', 'first_name' => 'Nombre Original', 'last_name' => 'Apellido Original', 'birth_date' => '2010-01-01',
        ]);

        // Con otra fecha: aviso genérico, no se enlaza y no se devuelve nada de lo que figura.
        $respuesta = $this->guardar([$this->hijo('50111222', ['fecha_nacimiento' => '2012-12-12'])])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hijos.0.fecha_nacimiento');

        $this->assertStringContainsString('No pudimos validar los datos de esa persona', $respuesta->json('errors')['hijos.0.fecha_nacimiento'][0]);
        $this->assertStringNotContainsString('Original', $respuesta->content());
        $this->assertStringNotContainsString('2010', $respuesta->content());
        $this->assertSame(0, $this->inscripcionDelAlumno()->householdMembers()->count());
    }

    public function test_equivocarse_de_fecha_muchas_veces_frena_los_intentos(): void
    {
        $this->pedirBeca('study');
        Person::factory()->create(['document_number' => '50111222', 'birth_date' => '2010-01-01']);

        for ($i = 1; $i <= IdentificacionDePersonasService::MAX_FALLOS; $i++) {
            $this->guardar([$this->hijo('50111222', ['fecha_nacimiento' => '2011-01-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)])])->assertUnprocessable();
        }

        // Pasado el límite, ni siquiera la fecha correcta se acepta hasta que pase un rato.
        $this->guardar([$this->hijo('50111222', ['fecha_nacimiento' => '2010-01-01'])])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hijos.0.fecha_nacimiento');
        $this->assertSame(0, $this->inscripcionDelAlumno()->householdMembers()->count());
    }

    public function test_si_el_hijo_existe_con_datos_vacios_se_completan(): void
    {
        $this->pedirBeca('study');
        $existente = Person::factory()->create(['document_number' => '50111222']);

        $this->guardar([$this->hijo('50111222')])->assertOk();

        $this->assertSame('Lucas', $existente->fresh()->first_name);
    }

    public function test_los_hijos_son_de_cada_inscripcion(): void
    {
        $this->pedirBeca('study');
        $otro = User::factory()->create();
        $this->pedirBeca('study', $otro);
        $this->guardar([$this->hijo('50111222')])->assertOk();

        $this->actingAs($otro)->getJson(self::URL)->assertOk()->assertExactJson(['data' => []]);

        $this->guardar([$this->hijo('50111333')], $otro)->assertOk();
        $this->assertSame(1, $this->inscripcionDelAlumno()->householdMembers()->count());
    }

    /* ------------------------------ Validaciones ------------------------------ */

    public function test_la_lista_es_obligatoria(): void
    {
        $this->pedirBeca('study');

        $this->actingAs($this->alumno)->putJson(self::URL, [])->assertJsonValidationErrors(['hijos']);
    }

    public function test_cada_dato_del_hijo_es_obligatorio(): void
    {
        $this->pedirBeca('study');

        $this->guardar([[]])->assertJsonValidationErrors([
            'hijos.0.dni', 'hijos.0.nombre', 'hijos.0.apellido', 'hijos.0.fecha_nacimiento',
        ]);
    }

    public function test_el_error_dice_en_que_hijo_esta(): void
    {
        $this->pedirBeca('study');

        $this->guardar([$this->hijo('50111222'), $this->hijo('50111333', ['nombre' => ''])])
            ->assertJsonValidationErrors(['hijos.1.nombre' => 'El campo nombre es obligatorio.'])
            ->assertJsonMissingValidationErrors(['hijos.0.nombre']);

        $this->assertSame(0, HouseholdMember::count(), 'Si hay un error no se guarda ninguno');
    }

    public function test_valida_dni_y_fecha(): void
    {
        $this->pedirBeca('study');

        $this->guardar([$this->hijo('123', ['fecha_nacimiento' => now()->addDay()->format('Y-m-d')])])
            ->assertJsonValidationErrors(['hijos.0.dni', 'hijos.0.fecha_nacimiento']);
    }

    public function test_no_acepta_el_mismo_dni_dos_veces(): void
    {
        $this->pedirBeca('study');

        $this->guardar([$this->hijo('50111222'), $this->hijo('50.111.222')])
            ->assertJsonValidationErrors(['hijos.0.dni' => 'Este DNI está repetido en la lista.']);
    }

    public function test_no_acepta_el_dni_del_propio_alumno(): void
    {
        $this->pedirBeca('study');

        $this->guardar([$this->hijo('30111222')])
            ->assertJsonValidationErrors(['hijos.0.dni' => 'Ese es tu propio DNI.']);
    }

    public function test_no_acepta_como_hijo_a_alguien_ya_cargado_como_madre(): void
    {
        $this->pedirBeca('study');
        $madre = Person::factory()->create(['document_number' => '20111222']);
        HouseholdMember::factory()->create([
            'inscription_id' => $this->inscripcionDelAlumno()->id,
            'person_id' => $madre->id,
            'relationship' => HouseholdRelationship::Madre,
        ]);

        $this->guardar([$this->hijo('20111222')])
            ->assertJsonValidationErrors(['hijos.0.dni' => 'Ese DNI ya está cargado en tu inscripción como madre.']);

        $this->assertSame(HouseholdRelationship::Madre, HouseholdMember::sole()->relationship);
    }
}
