<?php

namespace Tests\Feature;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\PasoInscripcion;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\User;
use App\Notifications\CuentaCreada;
use App\Rules\Cuil;
use Database\Seeders\TipoDocumentoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** La oficina ve y edita lo mismo que completa el ciudadano, en inscripciones web y presenciales. */
class CargaDeInscripcionEnElPanelTest extends TestCase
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

    private function inscripcion(?Persona $persona = null, array $datos = []): Inscripcion
    {
        return Inscripcion::create($datos + [
            'convocatoria_id' => $this->convocatoria->id,
            'solicitante_id' => ($persona ?? Persona::factory()->create())->id,
            'estado' => EstadoInscripcion::EnRevision,
            'canal' => CanalInscripcion::Web,
        ]);
    }

    private function guardar(Inscripcion $inscripcion, PasoInscripcion $paso, array $datos)
    {
        $url = route('admin.inscripciones.presencial.paso', [$inscripcion, $paso]);

        return $this->from($url)->post($url, $datos);
    }

    private function datosDePersona(string $dni, string $prefijo = ''): array
    {
        $datos = [
            'dni' => $dni, 'cuil' => Cuil::generate($dni), 'nombre' => 'Ana', 'apellido' => 'Paz', 'fecha_nacimiento' => '1990-05-10',
            'nacionalidad' => 'Argentina', 'estado_civil' => 'casado', 'telefono' => '2983111222', 'email' => 'ana@example.com',
            'calle' => 'Colón', 'numero' => '123', 'piso' => '2', 'departamento' => 'B', 'localidad' => 'Claromecó',
        ];

        return collect($datos)->mapWithKeys(fn ($valor, $campo) => [$prefijo.$campo => $valor])->all();
    }

    public function test_carga_presencial_completa_de_punta_a_punta(): void
    {
        $this->get(route('admin.inscripciones.presencial.create'))->assertRedirect('/admin/inscripciones/presencial/pasos/crear');
        $this->get(route('admin.inscripciones.presencial.pasos.crear'))->assertRedirect();
        $inscripcion = Inscripcion::sole();

        $this->guardar($inscripcion, PasoInscripcion::Datos, [
            ...$this->datosDePersona('30111222'), 'dni' => '30.111.222', 'accion' => 'continuar',
            'dni_frente' => UploadedFile::fake()->image('frente.jpg'),
            'residencia' => [UploadedFile::fake()->image('luz.jpg'), UploadedFile::fake()->image('gas.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::GrupoFamiliar]));

        $this->guardar($inscripcion, PasoInscripcion::GrupoFamiliar, ['integrantes' => [3 => [
            'dni' => '31222333', 'nombre' => 'Leo', 'apellido' => 'Ruiz', 'vinculo' => 'pareja', 'aporta_ingresos' => '1',
            'tipo' => 'informal', 'monto_mensual' => '450.000,50',
            'planilla_testigos' => UploadedFile::fake()->create('testigos.pdf', 10, 'application/pdf'),
        ]]])->assertSessionHasNoErrors();

        $this->guardar($inscripcion, PasoInscripcion::Ingresos, ['tipo' => 'dependencia', 'monto_mensual' => '850.000', 'antiguedad_meses' => '30'])
            ->assertSessionHasNoErrors();
        $this->guardar($inscripcion, PasoInscripcion::Fiador, [
            ...$this->datosDePersona('28333444', 'fiador_'), 'fiador_nombre' => 'Raúl',
            'fiador_ingresos' => UploadedFile::fake()->create('recibo.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->guardar($inscripcion, PasoInscripcion::Declaraciones, ['ddjj_inmuebles' => UploadedFile::fake()->create('ddjj.pdf', 10, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $this->guardar($inscripcion, PasoInscripcion::Revisar, ['accion' => 'registrar'])->assertSessionHasErrors('acepta_pliego');
        $this->guardar($inscripcion, PasoInscripcion::Revisar, ['accion' => 'registrar', 'acepta_pliego' => '1'])
            ->assertRedirect(route('admin.inscripciones.show', $inscripcion));

        $inscripcion->refresh();
        $this->assertSame(EstadoInscripcion::EnRevision, $inscripcion->estado);
        $this->assertNotNull($inscripcion->fecha_envio);
        $this->assertSame('B', $inscripcion->solicitante->departamento);
        $this->assertEqualsCanonicalizing(['850000.00', '450000.50'], $inscripcion->ingresos->pluck('monto_mensual')->all());
        $this->assertCount(6, $inscripcion->documentos);
        $this->assertSame($inscripcion->garante_id, $inscripcion->documentos()->where('nombre_original', 'recibo.pdf')->sole()->persona_id);

        $this->get(route('admin.inscripciones.show', $inscripcion))->assertOk()
            ->assertSeeInOrder(['10/05/1990', 'Argentina', 'Casado/a', 'Leo', '450.000,50', '850.000,00', 'Raúl', 'testigos.pdf']);
        $this->get(route('admin.inscripciones.pdf', $inscripcion))->assertOk();

        foreach (PasoInscripcion::cases() as $paso) {
            $this->get(route('admin.inscripciones.presencial.paso', [$inscripcion, $paso]))->assertOk();
        }
        $this->get(route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::Fiador]))
            ->assertSee('name="fiador_dni"', false)->assertSee('28333444')->assertSee('recibo.pdf');
        $this->get(route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::GrupoFamiliar]))
            ->assertSee('name="integrantes[0][dni]"', false)->assertSee('31222333')->assertSee('data-proximo="1"', false);
    }

    public function test_edita_una_inscripcion_web_sin_cambiar_su_estado(): void
    {
        $persona = User::factory()->create()->persona;
        $inscripcion = $this->inscripcion($persona);

        $this->guardar($inscripcion, PasoInscripcion::Datos, [...$this->datosDePersona('30111222'), 'piso' => ''])->assertSessionHasNoErrors();

        $this->assertSame('30111222', $persona->refresh()->dni);
        $this->assertNull($persona->piso);
        $this->assertNotNull($persona->usuario_id);
        $this->assertSame(EstadoInscripcion::EnRevision, $inscripcion->refresh()->estado);
    }

    public function test_cambiar_el_estado_no_toca_los_datos(): void
    {
        $inscripcion = $this->inscripcion();
        $nombre = $inscripcion->solicitante->nombre;

        $this->patch(route('admin.inscripciones.update', $inscripcion), ['estado' => 'aceptada'])->assertSessionHasNoErrors();

        $this->assertSame(EstadoInscripcion::Aceptada, $inscripcion->refresh()->estado);
        $this->assertSame($nombre, $inscripcion->solicitante->nombre);
    }

    public function test_sin_solicitante_no_avanza_ni_se_acepta(): void
    {
        $inscripcion = $this->inscripcion(datos: ['estado' => EstadoInscripcion::Incompleta]);
        $inscripcion->update(['solicitante_id' => null]);

        $this->get(route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::Ingresos]))->assertRedirect()->assertSessionHas('error');
        $this->patch(route('admin.inscripciones.update', $inscripcion), ['estado' => 'aceptada'])->assertSessionHas('error');
        $this->get(route('admin.inscripciones.show', $inscripcion))->assertOk();
        $this->assertSame(EstadoInscripcion::Incompleta, $inscripcion->refresh()->estado);
    }

    public function test_dni_repetidos(): void
    {
        $otra = Persona::factory()->create(['dni' => '33444555', 'telefono' => '2983999']);
        $inscripcion = $this->inscripcion();
        $dni = $inscripcion->solicitante->dni;

        $this->guardar($inscripcion, PasoInscripcion::Datos, $this->datosDePersona('33444555'))->assertSessionHasErrors('dni');
        $this->guardar($inscripcion, PasoInscripcion::Fiador, $this->datosDePersona($dni, 'fiador_'))->assertSessionHasErrors('fiador_dni');
        $this->guardar($inscripcion, PasoInscripcion::GrupoFamiliar, ['integrantes' => [['dni' => $dni, 'nombre' => 'A', 'apellido' => 'B', 'vinculo' => 'hijo']]])
            ->assertSessionHasErrors('integrantes.0.dni');

        // Una persona ya cargada se vincula y no pierde lo que tenía.
        $this->guardar($inscripcion, PasoInscripcion::GrupoFamiliar, ['integrantes' => [['dni' => '33444555', 'nombre' => 'A', 'apellido' => 'B', 'vinculo' => 'hijo', 'telefono' => '']]])
            ->assertSessionHasNoErrors();
        $this->assertSame($otra->id, $inscripcion->integrantes()->sole()->persona_id);
        $this->assertSame('2983999', $otra->refresh()->telefono);

        // Nueva inscripción para alguien que ya tiene una en esta convocatoria.
        $vacia = $this->inscripcion(datos: ['estado' => EstadoInscripcion::Incompleta]);
        $vacia->update(['solicitante_id' => null]);
        $this->guardar($vacia, PasoInscripcion::Datos, $this->datosDePersona($dni))->assertSessionHasErrors('dni');
    }

    public function test_un_error_conserva_lo_escrito_en_el_grupo_familiar(): void
    {
        $inscripcion = $this->inscripcion();
        $url = route('admin.inscripciones.presencial.paso', [$inscripcion, PasoInscripcion::GrupoFamiliar]);

        $this->followingRedirects()->from($url)->post($url, ['integrantes' => [4 => ['dni' => '1', 'nombre' => 'Bruno', 'vinculo' => 'hijo']]])
            ->assertOk()->assertSee('value="Bruno"', false)->assertSee('data-proximo="5"', false)->assertSee('El DNI debe tener 7 u 8 números.');
    }

    public function test_quitar_integrante_y_fiador_saca_sus_datos_de_la_inscripcion(): void
    {
        $inscripcion = $this->inscripcion();
        $this->guardar($inscripcion, PasoInscripcion::GrupoFamiliar, ['integrantes' => [[
            'dni' => '31222333', 'nombre' => 'Leo', 'apellido' => 'Ruiz', 'vinculo' => 'pareja', 'aporta_ingresos' => '1', 'tipo' => 'informal', 'monto_mensual' => '100',
            'dni_frente' => UploadedFile::fake()->image('leo.jpg'),
        ]]]);
        $this->guardar($inscripcion, PasoInscripcion::Fiador, [...$this->datosDePersona('28333444', 'fiador_'), 'fiador_dni_frente' => UploadedFile::fake()->image('f.jpg')]);
        $this->assertSame(2, $inscripcion->documentos()->count());

        $this->guardar($inscripcion, PasoInscripcion::GrupoFamiliar, []);
        $this->guardar($inscripcion, PasoInscripcion::Fiador, ['accion' => 'quitar_fiador']);

        $this->assertNull($inscripcion->refresh()->garante_id);
        $this->assertSame([0, 0, 0], [$inscripcion->integrantes()->count(), $inscripcion->ingresos()->count(), $inscripcion->documentos()->count()]);
        $this->assertDatabaseHas('personas', ['dni' => '31222333']);
    }

    public function test_un_archivo_nuevo_reemplaza_al_anterior_y_se_controla_el_formato(): void
    {
        $inscripcion = $this->inscripcion();

        foreach (['uno.pdf', 'dos.pdf'] as $nombre) {
            $this->guardar($inscripcion, PasoInscripcion::Declaraciones, ['ddjj_ingresos' => UploadedFile::fake()->create($nombre, 10, 'application/pdf')]);
        }

        $this->assertSame('dos.pdf', $inscripcion->documentos()->sole()->nombre_original);
        $this->guardar($inscripcion, PasoInscripcion::Declaraciones, ['ddjj_ingresos' => UploadedFile::fake()->image('foto.jpg')])->assertSessionHasErrors('ddjj_ingresos');
        $this->guardar($inscripcion, PasoInscripcion::Declaraciones, ['ddjj_ingresos' => UploadedFile::fake()->create('g.pdf', 6000, 'application/pdf')])->assertSessionHasErrors('ddjj_ingresos');
    }

    public function test_edita_al_ciudadano_desde_su_perfil(): void
    {
        $usuario = User::factory()->create();

        $this->get(route('admin.personas.edit', $usuario->persona))->assertOk();
        $this->followingRedirects()->patch(route('admin.personas.update', $usuario->persona), $this->datosDePersona('30111222'))
            ->assertOk()->assertSee('Datos del ciudadano actualizados.')->assertSee('Claromecó');

        $this->from('/x')->patch(route('admin.personas.update', $usuario->persona), $this->datosDePersona($this->admin->persona->dni))
            ->assertSessionHasErrors('dni');
    }

    public function test_crea_la_cuenta_con_enlace(): void
    {
        Notification::fake();
        $persona = $this->inscripcion()->solicitante;

        $this->get(route('admin.ciudadanos.index', ['cuenta' => 'sin']))->assertOk()->assertSee($persona->dni);
        $this->get(route('admin.personas.show', $persona))->assertOk()->assertSee('Crear cuenta web');
        $this->post(route('admin.personas.cuenta', $persona), ['email' => 'Vecina@Example.com', 'modo' => 'enlace'])->assertSessionHas('status');

        $usuario = $persona->refresh()->usuario;
        $this->assertSame('vecina@example.com', $usuario->email);
        $this->assertTrue($usuario->hasRole('ciudadano'));
        $this->assertFalse(Hash::check($persona->dni, $usuario->password));
        Notification::assertSentTo($usuario, CuentaCreada::class, fn ($aviso) => $aviso->token !== null);
        $this->get(route('admin.ciudadanos.index'))->assertOk()->assertSee('vecina@example.com')->assertSee($persona->dni);
        $this->get(route('admin.ciudadanos.show', $usuario))->assertOk();
        $this->actingAs($usuario)->get(route('panel'))->assertOk();
    }

    public function test_crea_la_cuenta_con_clave_inicial(): void
    {
        Notification::fake();
        $persona = $this->inscripcion()->solicitante;
        $url = route('admin.personas.cuenta', $persona);

        $this->post($url, ['email' => 'v@example.com', 'modo' => 'clave'])->assertSessionHasErrors('password');
        $this->post($url, ['email' => $this->admin->email, 'modo' => 'enlace'])->assertSessionHasErrors('email');
        $this->post($url, ['email' => 'v@example.com', 'modo' => 'clave', 'password' => 'lote-seguro-9'])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('lote-seguro-9', $persona->refresh()->usuario->password));
        Notification::assertSentTo($persona->usuario, CuentaCreada::class, fn ($aviso) => $aviso->token === null);
        $this->post($url, ['email' => 'otra@example.com', 'modo' => 'enlace'])->assertSessionHas('error');
    }

    public function test_inscribe_a_un_ciudadano_con_cuenta_sin_duplicar(): void
    {
        $persona = User::factory()->create()->persona;
        $url = route('admin.inscripciones.presencial.pasos.crear', ['persona' => $persona->id]);

        $this->get($url)->assertRedirect();
        $this->get($url)->assertRedirect();

        $this->assertSame($persona->id, Inscripcion::sole()->solicitante_id);
    }

    public function test_un_ciudadano_no_entra(): void
    {
        $inscripcion = $this->inscripcion();
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.personas.edit', $inscripcion->solicitante))->assertForbidden();
        $this->post(route('admin.personas.cuenta', $inscripcion->solicitante), [])->assertForbidden();
        $this->guardar($inscripcion, PasoInscripcion::Datos, [])->assertForbidden();
    }
}
