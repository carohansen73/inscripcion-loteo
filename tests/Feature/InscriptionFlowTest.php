<?php

namespace Tests\Feature;

use App\Models\Inscription;
use App\Models\InscriptionAcademic;
use App\Models\InscriptionFile;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Flujo del alumno: registro -> inscripcion -> wizard -> perfil -> datos academicos.
 * Beca 1 = Estudio (E), beca 2 = Transporte (T), segun ScholarshipSeeder.
 *
 * Usa truncado (no transacciones) porque los seeders referencian ids fijos y
 * MySQL no reinicia el autoincrement al hacer rollback.
 */
class InscriptionFlowTest extends TestCase
{
    use DatabaseTruncation;

    private const ESTUDIO = 1;
    private const TRANSPORTE = 2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    private function inscription(User $user, int $scholarshipId = self::ESTUDIO): Inscription
    {
        return Inscription::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarshipId,
            'year' => now()->year,
            'status' => 'EN_PROCESO',
        ]);
    }

    private function profileData(array $override = []): array
    {
        return array_merge([
            'name' => 'Ana',
            'lastname' => 'Perez',
            'cuil' => '27311111110',
            'phone' => '2983555555',
            'birthday' => '2005-03-10',
            'city' => 'Tres Arroyos',
            'postcode' => '7500',
            'marital_state' => 'Soltero',
            'occupation' => 'Estudiante',
            'income' => '0',
            'street' => 'Calle Falsa',
            'number' => '123',
        ], $override);
    }

    /* ------------------------------ Registro ------------------------------ */

    public function test_registro_con_dni_crea_usuario_y_loguea(): void
    {
        $this->post('/register', [
            'dni' => '30111222',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['dni' => '30111222', 'email' => 'ana@example.com']);
    }

    public function test_registro_rechaza_dni_repetido(): void
    {
        User::factory()->create(['dni' => '30111222']);

        $this->post('/register', [
            'dni' => '30111222',
            'email' => 'otra@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('dni');
    }

    /* ------------------------------ Home / crear inscripcion ------------------------------ */

    public function test_home_lista_las_becas(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/inicio')
            ->assertOk();
    }

    public function test_crear_inscripcion_y_no_duplicar_en_el_mismo_anio(): void
    {
        $user = User::factory()->create();

        $first = $this->actingAs($user)->postJson('/api/inscriptions', ['scholarship_id' => self::ESTUDIO]);
        $first->assertStatus(201);

        $this->actingAs($user)->postJson('/api/inscriptions', ['scholarship_id' => self::ESTUDIO])->assertStatus(201);

        $this->assertSame(1, Inscription::where('user_id', $user->id)->count());
        $this->assertSame('EN_PROCESO', Inscription::first()->status);
    }

    public function test_crear_inscripcion_exige_beca_valida(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/inscriptions', ['scholarship_id' => 99])
            ->assertStatus(422);
    }

    /* ------------------------------ Wizard ------------------------------ */

    /**
     * Cada @vite([...]) de las vistas de perfil (pasos 1, 3 y 4) debe existir y ser un entry de
     * vite.config.js; si no, el build de produccion devuelve 500 en la pantalla.
     */
    public function test_los_entries_de_vite_de_los_pasos_de_perfil_estan_en_vite_config(): void
    {
        $config = file_get_contents(base_path('vite.config.js'));
        $faltantes = [];

        foreach (['step1', 'step3-study'] as $view) {
            // Ignoro los @vite que estan dentro de comentarios Blade
            $content = preg_replace('/\{\{--.*?--\}\}/s', '', file_get_contents(resource_path("views/student/inscription/steps/{$view}.blade.php")));
            preg_match_all("/@vite\(\[([^\]]*)\]\)/", $content, $blocks);

            foreach ($blocks[1] as $block) {
                preg_match_all("/'(resources\/[^']+)'/", $block, $entries);

                foreach ($entries[1] as $entry) {
                    if (! file_exists(base_path($entry))) {
                        $faltantes[] = "{$entry} NO EXISTE ({$view})";
                    } elseif (! str_contains($config, "'{$entry}'")) {
                        $faltantes[] = "{$entry} falta en vite.config.js ({$view})";
                    }
                }
            }
        }

        $this->assertSame([], $faltantes);
    }

    public function test_wizard_estudio_renderiza_los_pasos_de_perfil(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        // Paso 1 (alumno), 2 (academica), 3 (madre) y 4 (padre)
        foreach (range(1, 4) as $step) {
            $this->actingAs($user)
                ->get("/inscripciones/{$inscription->id}/paso/{$step}")
                ->assertOk();
        }
    }

    public function test_wizard_paso_inexistente_vuelve_al_paso_1(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        $this->actingAs($user)
            ->get("/inscripciones/{$inscription->id}/paso/9")
            ->assertRedirect(route('inscripciones.wizard', [$inscription->id, 1]));
    }

    /* ------------------------------ Paso 1: perfil ------------------------------ */

    public function test_perfil_me_devuelve_null_si_todavia_no_existe(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        $this->actingAs($user)
            ->getJson("/api/inscriptions/{$inscription->id}/student-profile/me")
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_guardar_perfil_estudio_crea_profile_con_imagenes(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        $this->actingAs($user)
            ->post("/api/inscriptions/{$inscription->id}/student-profile", $this->profileData() + [
                'front_document' => UploadedFile::fake()->image('frente.jpg'),
                'back_document' => UploadedFile::fake()->image('dorso.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        $profile = Profile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('student', $profile->profile_type);
        $this->assertSame('Ana', $profile->name);
        Storage::disk('public')->assertExists($profile->front_document);
        Storage::disk('public')->assertExists($profile->back_document);
    }

    public function test_guardar_perfil_estudio_exige_domicilio(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        $this->actingAs($user)
            ->postJson("/api/inscriptions/{$inscription->id}/student-profile", $this->profileData(['street' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('street');
    }

    public function test_guardar_perfil_transporte_no_exige_domicilio(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user, self::TRANSPORTE);

        $this->actingAs($user)
            ->postJson("/api/inscriptions/{$inscription->id}/student-profile", [
                'name' => 'Ana',
                'lastname' => 'Perez',
                'cuil' => '27311111110',
                'phone' => '2983555555',
                'birthday' => '2008-03-10',
                'city' => 'Tres Arroyos',
            ])
            ->assertStatus(201);
    }

    public function test_actualizar_perfil_no_pisa_campos_con_null(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);
        $url = "/api/inscriptions/{$inscription->id}/student-profile";

        $this->actingAs($user)->postJson($url, $this->profileData())->assertStatus(201);
        // Mismo CUIL y mismo usuario: es una actualizacion (200), no un duplicado
        $this->actingAs($user)->postJson($url, $this->profileData(['postcode' => null, 'city' => 'Otra']))->assertStatus(200);

        $profile = Profile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Otra', $profile->city);
        $this->assertSame('7500', $profile->postcode);
        $this->assertSame(1, Profile::count());
    }

    public function test_cuil_repetido_en_otro_usuario_se_rechaza(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->actingAs($a)->postJson("/api/inscriptions/{$this->inscription($a)->id}/student-profile", $this->profileData())->assertStatus(201);

        $this->actingAs($b)
            ->postJson("/api/inscriptions/{$this->inscription($b)->id}/student-profile", $this->profileData())
            ->assertStatus(422)
            ->assertJsonValidationErrors('cuil');

        $this->assertSame(1, Profile::count());
    }

    public function test_perfil_me_devuelve_el_perfil_guardado(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        $this->actingAs($user)->postJson("/api/inscriptions/{$inscription->id}/student-profile", $this->profileData())->assertStatus(201);

        $this->actingAs($user)
            ->getJson("/api/inscriptions/{$inscription->id}/student-profile/me")
            ->assertOk()
            ->assertJsonPath('data.cuil', '27311111110');
    }

    public function test_al_reemplazar_las_fotos_del_dni_se_borran_las_anteriores(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);
        $url = "/api/inscriptions/{$inscription->id}/student-profile";

        $this->actingAs($user)->post($url, $this->profileData() + [
            'front_document' => UploadedFile::fake()->image('frente.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $old = Profile::where('user_id', $user->id)->value('front_document');

        $this->actingAs($user)->post($url, $this->profileData() + [
            'front_document' => UploadedFile::fake()->image('frente2.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $new = Profile::where('user_id', $user->id)->value('front_document');
        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
    }

    /* ------------------------------ Paso 2: academica ------------------------------ */

    private function academicData(array $override = []): array
    {
        return array_merge([
            'career' => 'Ingenieria',
            'career_year' => 2,
            'establishment' => 'UNS',
            'establishment_city' => 'Bahia Blanca',
            'living_place' => 'Alquila',
            'owns_car' => 0,
        ], $override);
    }

    public function test_archivos_requeridos_del_paso_2_estudio(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        $response = $this->actingAs($user)
            ->getJson("/api/inscriptions/{$inscription->id}/required-files?step=2&period=inicial")
            ->assertOk();

        $this->assertCount(4, $response->json());
    }

    public function test_guardar_datos_academicos_con_archivos_y_reemplazo(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);
        $url = "/api/inscriptions/{$inscription->id}/academic";

        $this->actingAs($user)->post($url, $this->academicData() + [
            'file_1' => UploadedFile::fake()->create('constancia.pdf', 100, 'application/pdf'),
            'file_2' => UploadedFile::fake()->create('analitico.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame(1, InscriptionAcademic::count());
        $this->assertSame(2, InscriptionFile::count());
        $old = InscriptionFile::where('file_type_id', 1)->value('file_path');
        Storage::disk('public')->assertExists($old);

        // Reemplazo: mismo tipo, archivo nuevo, se borra el viejo
        $this->actingAs($user)->post($url, $this->academicData(['career' => 'Medicina']) + [
            'file_1' => UploadedFile::fake()->create('constancia2.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame(1, InscriptionAcademic::count());
        $this->assertSame('Medicina', InscriptionAcademic::first()->career);
        $this->assertSame(2, InscriptionFile::count());
        Storage::disk('public')->assertMissing($old);
    }

    public function test_guardar_datos_academicos_valida_campos(): void
    {
        $user = User::factory()->create();
        $inscription = $this->inscription($user);

        $this->actingAs($user)
            ->postJson("/api/inscriptions/{$inscription->id}/academic", $this->academicData(['career' => '']))
            ->assertStatus(422);
    }

}
