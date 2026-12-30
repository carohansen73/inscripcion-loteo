<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Enums\PasoInscripcion;
use App\Http\Requests\Admin\PasoInscripcionRequest;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Guarda cada paso de una inscripción desde el panel, sea web o presencial. Recibe los datos ya validados
 * (PasoInscripcionRequest). Los campos son los mismos que completa el ciudadano.
 */
class CargaInscripcionService
{
    /** Por grupo: campo del formulario => [código en `tipos_documento`, cuántos archivos admite]. */
    public const DOCUMENTOS = [
        'datos' => ['dni_frente' => ['dni_frente', 1], 'dni_dorso' => ['dni_dorso', 1], 'residencia' => ['residencia', 2]],
        'integrante' => [
            'dni_frente' => ['dni_frente', 1], 'dni_dorso' => ['dni_dorso', 1],
            'certificacion_ingresos' => ['certificacion_ingresos', 1], 'planilla_testigos' => ['planilla_testigos', 1],
        ],
        'ingresos' => ['certificacion_ingresos' => ['certificacion_ingresos', 1], 'planilla_testigos' => ['planilla_testigos', 1]],
        'fiador' => [
            'fiador_dni_frente' => ['dni_frente', 1], 'fiador_dni_dorso' => ['dni_dorso', 1],
            'fiador_ingresos' => ['certificacion_ingresos', 1],
        ],
        'declaraciones' => [
            'ddjj_inmuebles' => ['ddjj_inmuebles', 1], 'ddjj_planes_vivienda' => ['ddjj_planes_vivienda', 1],
            'ddjj_ingresos' => ['ddjj_ingresos', 1], 'ddjj_garante' => ['ddjj_garante', 1],
            'ddjj_domicilio' => ['ddjj_domicilio', 1], 'ddjj_construccion' => ['ddjj_construccion', 1],
            'ddjj_forma_de_pago' => ['ddjj_forma_de_pago', 1],
            'alumno_regular' => ['alumno_regular', 1], 'ddjj_excepcion' => ['ddjj_excepcion', 1],
        ],
    ];

    public function guardar(Inscripcion $inscripcion, PasoInscripcion $paso, PasoInscripcionRequest $request): void
    {
        DB::transaction(function () use ($inscripcion, $paso, $request) {
            $datos = $request->validated();
            $actor = $request->user();

            if ($request->has('mensaje_oficina')) {
                $inscripcion->update(['mensaje_oficina' => $datos['mensaje_oficina'] ?? null]);
            }

            match ($paso) {
                PasoInscripcion::Datos => $this->guardarSolicitante($inscripcion, $datos, $actor),
                PasoInscripcion::GrupoFamiliar => $this->guardarGrupo($inscripcion, $datos['integrantes'] ?? [], $actor),
                PasoInscripcion::Ingresos => $this->guardarIngresosDelSolicitante($inscripcion, $datos, $actor),
                PasoInscripcion::Fiador => $this->guardarFiador($inscripcion, $datos, $request, $actor),
                PasoInscripcion::Declaraciones => $this->guardarArchivos($inscripcion, $inscripcion->solicitante, 'declaraciones', $datos, $actor),
                PasoInscripcion::Revisar => $request->input('accion') === 'registrar' ? $this->registrar($inscripcion) : null,
            };
        });
    }

    private function guardarSolicitante(Inscripcion $inscripcion, array $datos, User $actor): void
    {
        $persona = $this->guardarPersona($inscripcion->solicitante, $datos);
        $inscripcion->solicitante()->associate($persona)->save();
        $this->guardarArchivos($inscripcion, $persona, 'datos', $datos, $actor);
    }

    private function guardarGrupo(Inscripcion $inscripcion, array $filas, User $actor): void
    {
        $actuales = $inscripcion->integrantes()->with('persona')->get()->keyBy('id');
        $quedan = collect($filas)->pluck('id')->filter()->map(fn ($id) => (int) $id);

        foreach ($actuales->except($quedan->all()) as $integrante) {
            $integrante->delete();

            if ($integrante->persona_id !== $inscripcion->garante_id) {
                $this->quitarLoDe($inscripcion, $integrante->persona_id);
            }
        }

        foreach ($filas as $fila) {
            $integrante = $actuales[(int) ($fila['id'] ?? 0)] ?? $inscripcion->integrantes()->make();
            $aporta = (bool) ($fila['aporta_ingresos'] ?? false);

            $persona = $this->guardarPersona($integrante->persona, $fila);
            $integrante->fill(['vinculo' => $fila['vinculo'], 'aporta_ingresos' => $aporta]);
            $integrante->persona()->associate($persona)->save();

            $this->guardarIngreso($inscripcion, $persona, $aporta ? $fila : []);
            $this->guardarArchivos($inscripcion, $persona, 'integrante', $fila, $actor);
        }
    }

    private function guardarIngresosDelSolicitante(Inscripcion $inscripcion, array $datos, User $actor): void
    {
        $this->guardarIngreso($inscripcion, $inscripcion->solicitante, $datos);
        $this->guardarArchivos($inscripcion, $inscripcion->solicitante, 'ingresos', $datos, $actor);
    }

    private function guardarFiador(Inscripcion $inscripcion, array $datos, PasoInscripcionRequest $request, User $actor): void
    {
        if ($request->quitaFiador()) {
            $anterior = $inscripcion->garante_id;
            $inscripcion->garante()->dissociate()->save();

            if ($anterior && ! $inscripcion->integrantes()->where('persona_id', $anterior)->exists()) {
                $this->quitarLoDe($inscripcion, $anterior);
            }

            return;
        }

        if (! $request->hayFiador()) {
            return;
        }

        $persona = $this->guardarPersona($inscripcion->garante, $datos, 'fiador_');
        $inscripcion->garante()->associate($persona)->save();
        $this->guardarArchivos($inscripcion, $persona, 'fiador', $datos, $actor);
    }

    /**
     * Actualiza a la persona ya vinculada o, si no hay, busca una con ese DNI o la crea. A una persona que ya existía
     * no se le borra nada: solo se le suma o corrige lo que se completó.
     */
    private function guardarPersona(?Persona $actual, array $datos, string $prefijo = ''): Persona
    {
        $valores = [];

        foreach (array_keys(PasoInscripcionRequest::CAMPOS_PERSONA) as $campo) {
            if (array_key_exists($prefijo.$campo, $datos)) {
                $valores[$campo] = $datos[$prefijo.$campo];
            }
        }

        if (! $actual) {
            $actual = Persona::firstOrNew(['dni' => $valores['dni']]);
            $valores = array_filter($valores, fn ($valor) => $valor !== null);
        }

        $actual->fill($valores)->save();

        return $actual;
    }

    private function guardarIngreso(Inscripcion $inscripcion, Persona $persona, array $datos): void
    {
        if (blank($datos['tipo'] ?? null)) {
            $inscripcion->ingresos()->where('persona_id', $persona->id)->delete();

            return;
        }

        $inscripcion->ingresos()->updateOrCreate(['persona_id' => $persona->id], [
            'tipo' => $datos['tipo'],
            'monto_mensual' => $datos['monto_mensual'],
            'antiguedad_meses' => $datos['antiguedad_meses'] ?? null,
        ]);
    }

    /** Guarda los archivos nuevos. De cada tipo quedan los últimos que se admiten: los anteriores se dan de baja. */
    private function guardarArchivos(Inscripcion $inscripcion, Persona $persona, string $grupo, array $datos, User $actor): void
    {
        $disco = (string) config('loteo.documentos.disco');

        foreach (self::DOCUMENTOS[$grupo] as $campo => [$codigo, $cantidad]) {
            $archivos = array_filter(
                is_array($datos[$campo] ?? null) ? $datos[$campo] : [$datos[$campo] ?? null],
                fn ($archivo) => $archivo instanceof UploadedFile,
            );

            if ($archivos === []) {
                continue;
            }

            $tipoId = TipoDocumento::where('codigo', $codigo)->value('id');

            foreach ($archivos as $archivo) {
                $inscripcion->documentos()->create([
                    'tipo_documento_id' => $tipoId,
                    'persona_id' => $persona->id,
                    'disco' => $disco,
                    'ruta' => $archivo->store("inscripciones/{$inscripcion->id}", $disco),
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'mime' => $archivo->getMimeType(),
                    'tamano_kb' => (int) ceil($archivo->getSize() / 1024),
                    'subido_por' => $actor->id,
                ]);
            }

            $inscripcion->documentos()
                ->where('tipo_documento_id', $tipoId)
                ->where('persona_id', $persona->id)
                ->orderByDesc('id')
                ->get()
                ->skip($cantidad)
                ->each->delete();
        }
    }

    /** Ingresos y documentos de alguien que deja de formar parte de la inscripción. La persona no se borra. */
    private function quitarLoDe(Inscripcion $inscripcion, int $personaId): void
    {
        $inscripcion->ingresos()->where('persona_id', $personaId)->delete();
        $inscripcion->documentos()->where('persona_id', $personaId)->get()->each->delete();
    }

    private function registrar(Inscripcion $inscripcion): void
    {
        $inscripcion->update([
            'estado' => EstadoInscripcion::EnRevision,
            'fecha_aceptacion_pliego' => $inscripcion->fecha_aceptacion_pliego ?? now(),
            'fecha_envio' => $inscripcion->fecha_envio ?? now(),
        ]);
    }

    /**
     * Lo que falta o conviene revisar, por paso (clave: valor de PasoInscripcion). Es un aviso para la oficina: no bloquea.
     *
     * @return array<string, list<string>>
     */
    public function pendientes(Inscripcion $inscripcion): array
    {
        $inscripcion->loadMissing(['solicitante', 'garante', 'integrantes.persona', 'ingresos', 'documentos.tipo']);
        $solicitante = $inscripcion->solicitante;
        $fiador = $inscripcion->garante;
        $avisos = [];

        $tiene = fn (?Persona $persona, string ...$codigos) => $inscripcion->documentos
            ->contains(fn ($doc) => $doc->persona_id === $persona?->id && in_array($doc->tipo?->codigo, $codigos, true));

        $faltanDatos = function (?Persona $persona, bool $domicilio = true): ?string {
            $opcionales = ['email', 'piso', 'departamento', ...($domicilio ? [] : ['calle', 'numero', 'localidad'])];
            $faltan = array_filter(
                array_diff_key(PasoInscripcionRequest::CAMPOS_PERSONA, array_flip($opcionales)),
                fn ($campo) => blank($persona?->{$campo}),
                ARRAY_FILTER_USE_KEY,
            );

            return $faltan ? 'Falta completar: '.implode(', ', $faltan).'.' : null;
        };

        $edad = function (?Persona $persona): ?string {
            $anios = $persona?->edad();
            [$minima, $maxima] = [config('loteo.edad_minima'), config('loteo.edad_maxima')];

            return $anios !== null && ($anios < $minima || $anios > $maxima)
                ? "Tiene {$anios} años: el pliego pide entre {$minima} y {$maxima}."
                : null;
        };

        $faltaDni = fn (?Persona $persona) => $tiene($persona, 'dni_frente') && $tiene($persona, 'dni_dorso')
            ? null : 'Falta adjuntar el DNI (frente y dorso).';

        $avisos['datos'] = [$faltanDatos($solicitante), $edad($solicitante), $faltaDni($solicitante)];

        $avisos['grupo-familiar'] = $inscripcion->integrantes->map(function ($integrante) use ($faltanDatos, $faltaDni) {
            $partes = array_filter([$faltanDatos($integrante->persona, false), $faltaDni($integrante->persona)]);

            return $partes ? $integrante->persona->nombre_completo.': '.implode(' ', $partes) : null;
        })->all();

        if (config('loteo.grupo_familiar_obligatorio') && $inscripcion->integrantes->isEmpty()) {
            $avisos['grupo-familiar'][] = 'Falta cargar el grupo familiar.';
        }

        $avisos['ingresos'] = [
            $inscripcion->ingresos->contains('persona_id', $solicitante?->id) ? null : 'Faltan los ingresos del solicitante.',
            $tiene($solicitante, 'certificacion_ingresos', 'planilla_testigos') ? null : 'Falta adjuntar el comprobante de ingresos.',
        ];

        $avisos['fiador'] = $fiador
            ? [$faltanDatos($fiador), $edad($fiador), $faltaDni($fiador), $tiene($fiador, 'certificacion_ingresos') ? null : 'Falta el comprobante de ingresos del fiador.']
            : ['Falta cargar el fiador.'];

        $obligatorias = array_diff(array_keys(self::DOCUMENTOS['declaraciones']), ['alumno_regular', 'ddjj_excepcion']);
        $faltan = array_filter($obligatorias, fn ($codigo) => ! $tiene($solicitante, $codigo));
        $avisos['declaraciones'] = [$faltan ? 'Faltan '.count($faltan).' de '.count($obligatorias).' declaraciones juradas.' : null];

        return array_filter(array_map(fn ($lista) => array_values(array_filter($lista)), $avisos));
    }
}
