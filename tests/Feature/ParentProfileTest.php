<?php

namespace Tests\Feature;

use App\Models\Inscription;
use App\Models\Profile;
use App\Models\ProfileRelationship;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pasos 3 y 4 de la beca de estudio: madre y padre (o progenitor ausente).
 */
class ParentProfileTest extends TestCase
{
    use DatabaseTruncation;

    private User $user;

    private Profile $student;

    private Inscription $inscription;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');

        $this->user = User::factory()->create(['dni' => '40111222']);
        $this->student = Profile::factory()->create(['user_id' => $this->user->id]);
        $this->inscription = Inscription::create([
            'user_id' => $this->user->id,
            'scholarship_id' => 1,
            'year' => now()->year,
            'status' => 'EN_PROCESO',
        ]);
    }

    private function url(): string
    {
        return "/api/inscriptions/{$this->inscription->id}/parent-profile";
    }

    private function parentData(array $override = []): array
    {
        return array_merge([
            'parent_type' => 'mother',
            'name' => 'Marta',
            'lastname' => 'Gomez',
            'dni' => '20111222',
            'cuil' => '27201112220',
            'birthday' => '1975-06-20',
            'phone' => '2983111111',
            'occupation' => 'Docente',
            'income' => '800000',
        ], $override);
    }

    public function test_devuelve_null_si_todavia_no_se_cargo(): void
    {
        $this->actingAs($this->user)
            ->getJson($this->url().'?type=mother')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_el_tipo_es_obligatorio_y_valido(): void
    {
        $this->actingAs($this->user)->getJson($this->url())->assertStatus(422);
        $this->actingAs($this->user)->getJson($this->url().'?type=tio')->assertStatus(422);
        $this->actingAs($this->user)->postJson($this->url(), $this->parentData(['parent_type' => 'tio']))->assertStatus(422);
    }

    public function test_guarda_a_la_madre_y_la_enlaza_con_el_alumno(): void
    {
        $this->actingAs($this->user)
            ->postJson($this->url(), $this->parentData())
            ->assertOk()
            ->assertJsonPath('data.dni', '20111222')
            ->assertJsonPath('data.is_absent', false);

        $mother = Profile::where('dni', '20111222')->firstOrFail();
        $this->assertSame('parent', $mother->profile_type);
        $this->assertNull($mother->user_id);

        $this->assertDatabaseHas('profile_relationships', [
            'profile_id' => $this->student->id,
            'related_profile_id' => $mother->id,
            'relationship' => ProfileRelationship::MOTHER,
            'is_absent' => false,
        ]);
    }

    public function test_madre_y_padre_son_perfiles_distintos(): void
    {
        $this->actingAs($this->user)->postJson($this->url(), $this->parentData())->assertOk();
        $this->actingAs($this->user)->postJson($this->url(), $this->parentData([
            'parent_type' => 'father',
            'name' => 'Raul',
            'dni' => '19111222',
            'cuil' => '20191112220',
        ]))->assertOk();

        $this->assertSame(2, ProfileRelationship::count());
        $this->assertSame(3, Profile::count()); // alumno + madre + padre

        $this->actingAs($this->user)->getJson($this->url().'?type=father')->assertJsonPath('data.name', 'Raul');
        $this->actingAs($this->user)->getJson($this->url().'?type=mother')->assertJsonPath('data.name', 'Marta');
    }

    public function test_volver_a_guardar_actualiza_sin_duplicar(): void
    {
        $this->actingAs($this->user)->postJson($this->url(), $this->parentData())->assertOk();
        $this->actingAs($this->user)->postJson($this->url(), $this->parentData(['occupation' => 'Directora']))->assertOk();

        $this->assertSame(1, ProfileRelationship::count());
        $this->assertSame(2, Profile::count());
        $this->assertSame('Directora', Profile::where('dni', '20111222')->value('occupation'));
    }

    public function test_exige_los_datos_personales_si_no_esta_ausente(): void
    {
        $this->actingAs($this->user)
            ->postJson($this->url(), ['parent_type' => 'mother'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'lastname', 'dni', 'cuil']);
    }

    public function test_exige_haber_completado_el_paso_1(): void
    {
        $this->student->delete();

        $this->actingAs($this->user)
            ->postJson($this->url(), $this->parentData())
            ->assertStatus(422)
            ->assertJsonValidationErrors('profile');
    }

    public function test_rechaza_un_dni_que_ya_es_de_otra_persona(): void
    {
        // Progenitor de otro alumno (compartirlo entre hermanos esta pendiente, ver ESTADO.md)
        $otherParent = Profile::factory()->parent()->create(['dni' => '20111222']);
        ProfileRelationship::create([
            'profile_id' => Profile::factory()->create()->id,
            'related_profile_id' => $otherParent->id,
            'relationship' => ProfileRelationship::MOTHER,
        ]);

        $this->actingAs($this->user)
            ->postJson($this->url(), $this->parentData())
            ->assertStatus(422)
            ->assertJsonValidationErrors('dni');
    }

    public function test_el_dni_del_progenitor_no_puede_ser_el_del_alumno(): void
    {
        $this->actingAs($this->user)
            ->postJson($this->url(), $this->parentData(['dni' => '40111222']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('dni');
    }

    /* ------------------------------ Progenitor ausente ------------------------------ */

    public function test_progenitor_ausente_guarda_motivo_y_certificado_sin_perfil(): void
    {
        $this->actingAs($this->user)->post($this->url(), [
            'parent_type' => 'father',
            'is_absent' => '1',
            'absence_reason' => 'fallecido',
            'absence_certificate' => UploadedFile::fake()->create('acta.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.is_absent', true)
            ->assertJsonPath('data.absence_reason', 'fallecido');

        $relation = ProfileRelationship::firstOrFail();
        $this->assertTrue($relation->is_absent);
        $this->assertNull($relation->related_profile_id);
        $this->assertSame(ProfileRelationship::FATHER, $relation->relationship);
        Storage::disk('public')->assertExists($relation->absence_certificate_url);
        $this->assertSame(1, Profile::count()); // solo el alumno
    }

    public function test_ausente_exige_motivo_y_certificado(): void
    {
        $this->actingAs($this->user)
            ->postJson($this->url(), ['parent_type' => 'father', 'is_absent' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['absence_reason', 'absence_certificate']);
    }

    public function test_el_certificado_solo_acepta_pdf_o_imagen(): void
    {
        $this->actingAs($this->user)->post($this->url(), [
            'parent_type' => 'father',
            'is_absent' => '1',
            'absence_reason' => 'fallecido',
            'absence_certificate' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('absence_certificate');
    }

    public function test_cambiar_el_motivo_no_exige_subir_de_nuevo_el_certificado(): void
    {
        $data = ['parent_type' => 'father', 'is_absent' => '1', 'absence_reason' => 'fallecido'];

        $this->actingAs($this->user)->post($this->url(), $data + [
            'absence_certificate' => UploadedFile::fake()->create('acta.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();
        $path = ProfileRelationship::value('absence_certificate_url');

        $this->actingAs($this->user)
            ->postJson($this->url(), ['absence_reason' => 'no_relacion'] + $data)
            ->assertOk()
            ->assertJsonPath('data.absence_reason', 'no_relacion');

        Storage::disk('public')->assertExists($path);
    }

    /** Por ahora no se borra nada: marcar ausente solo desenlaza (ver "Pendiente de hacer" en ESTADO.md) */
    public function test_pasar_de_presente_a_ausente_desenlaza_pero_no_borra_el_perfil(): void
    {
        $this->actingAs($this->user)->postJson($this->url(), $this->parentData())->assertOk();
        $motherId = Profile::where('dni', '20111222')->value('id');

        $this->actingAs($this->user)->post($this->url(), [
            'parent_type' => 'mother',
            'is_absent' => '1',
            'absence_reason' => 'no_relacion',
            'absence_certificate' => UploadedFile::fake()->create('declaracion.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('profiles', ['id' => $motherId, 'dni' => '20111222']);

        $relation = ProfileRelationship::firstOrFail();
        $this->assertTrue($relation->is_absent);
        $this->assertNull($relation->related_profile_id);
    }

    public function test_pasar_de_ausente_a_presente_conserva_el_certificado_y_no_lo_muestra(): void
    {
        $this->actingAs($this->user)->post($this->url(), [
            'parent_type' => 'mother',
            'is_absent' => '1',
            'absence_reason' => 'fallecido',
            'absence_certificate' => UploadedFile::fake()->create('acta.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();
        $path = ProfileRelationship::value('absence_certificate_url');

        $this->actingAs($this->user)->postJson($this->url(), $this->parentData())
            ->assertOk()
            ->assertJsonPath('data.is_absent', false)
            ->assertJsonPath('data.absence_reason', null)
            ->assertJsonPath('data.absence_certificate_url', null);

        Storage::disk('public')->assertExists($path);
        $relation = ProfileRelationship::firstOrFail();
        $this->assertFalse($relation->is_absent);
        $this->assertNotNull($relation->related_profile_id);
    }

    public function test_al_volver_a_cargar_al_progenitor_se_reutiliza_su_perfil_huerfano(): void
    {
        $this->actingAs($this->user)->postJson($this->url(), $this->parentData())->assertOk();
        $motherId = Profile::where('dni', '20111222')->value('id');

        $this->actingAs($this->user)->post($this->url(), [
            'parent_type' => 'mother',
            'is_absent' => '1',
            'absence_reason' => 'fallecido',
            'absence_certificate' => UploadedFile::fake()->create('acta.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();

        // Mismo DNI otra vez: no es un duplicado, es el mismo perfil que quedó sin enlazar
        $this->actingAs($this->user)
            ->postJson($this->url(), $this->parentData(['occupation' => 'Jubilada']))
            ->assertOk();

        $this->assertSame(2, Profile::count()); // alumno + madre (no se creó otra)
        $this->assertSame($motherId, ProfileRelationship::firstOrFail()->related_profile_id);
        $this->assertSame('Jubilada', Profile::find($motherId)->occupation);
    }

    /* ------------------------------ Dueño de la inscripcion ------------------------------ */

    public function test_otro_usuario_no_puede_ver_ni_guardar(): void
    {
        $other = User::factory()->create();

        $this->actingAs($other)->getJson($this->url().'?type=mother')->assertForbidden();
        $this->actingAs($other)->postJson($this->url(), $this->parentData())->assertForbidden();
        $this->assertSame(0, ProfileRelationship::count());
    }
}
