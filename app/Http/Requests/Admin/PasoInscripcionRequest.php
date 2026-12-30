<?php

namespace App\Http\Requests\Admin;

use App\Enums\PasoInscripcion;
use App\Enums\TipoIngreso;
use App\Enums\Vinculo;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Services\CargaInscripcionService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Un paso de la inscripción guardado por la oficina. Se puede guardar a medias (es un borrador): solo es obligatorio
 * lo que hace falta para poder guardar cada cosa.
 */
class PasoInscripcionRequest extends FormRequest
{
    use ReglasDePersona;

    private function paso(): PasoInscripcion
    {
        return $this->route('paso');
    }

    private function inscripcion(): Inscripcion
    {
        return $this->route('inscripcion');
    }

    public function quitaFiador(): bool
    {
        return $this->paso() === PasoInscripcion::Fiador && $this->input('accion') === 'quitar_fiador';
    }

    /** ¿Se completó algo del fiador? Si no hay nada cargado, el paso se puede saltear. */
    public function hayFiador(): bool
    {
        if ($this->inscripcion()->garante_id !== null) {
            return true;
        }

        $campos = array_map(fn ($campo) => 'fiador_'.$campo, array_keys(self::CAMPOS_PERSONA));

        return collect($this->only($campos))->filter(fn ($valor) => filled($valor))->isNotEmpty()
            || collect(array_keys(CargaInscripcionService::DOCUMENTOS['fiador']))->contains(fn ($campo) => $this->hasFile($campo));
    }

    protected function prepareForValidation(): void
    {
        $cambios = [];

        foreach (['dni', 'cuil', 'fiador_dni', 'fiador_cuil'] as $campo) {
            if ($this->has($campo)) {
                $cambios[$campo] = $this->soloDigitos($this->input($campo));
            }
        }

        if ($this->has('monto_mensual')) {
            $cambios['monto_mensual'] = $this->monto($this->input('monto_mensual'));
        }

        if (is_array($this->input('integrantes'))) {
            $cambios['integrantes'] = collect($this->input('integrantes'))
                ->filter(fn ($fila) => is_array($fila))
                ->map(fn (array $fila) => array_merge($fila, [
                    'dni' => $this->soloDigitos($fila['dni'] ?? null),
                    'cuil' => $this->soloDigitos($fila['cuil'] ?? null),
                    'monto_mensual' => $this->monto($fila['monto_mensual'] ?? null),
                ]))
                ->all();
        }

        $this->merge($cambios);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $reglas = ['mensaje_oficina' => ['nullable', 'string', 'max:2000']];

        if ($this->quitaFiador()) {
            return $reglas;
        }

        return $reglas + match ($this->paso()) {
            PasoInscripcion::Datos => $this->reglasDePersona(nombreObligatorio: ! $this->inscripcion()->estado->admiteCambios())
                + $this->reglasDeArchivos('datos'),
            PasoInscripcion::GrupoFamiliar => $this->reglasDelGrupo(),
            PasoInscripcion::Ingresos => $this->reglasDeIngresos() + $this->reglasDeArchivos('ingresos'),
            PasoInscripcion::Fiador => ($this->hayFiador() ? $this->reglasDePersona('fiador_') : []) + $this->reglasDeArchivos('fiador'),
            PasoInscripcion::Declaraciones => $this->reglasDeArchivos('declaraciones'),
            PasoInscripcion::Revisar => $this->input('accion') === 'registrar' ? ['acepta_pliego' => ['accepted']] : [],
        };
    }

    /** @return array<string, mixed> */
    private function reglasDelGrupo(): array
    {
        $reglas = ['integrantes' => ['nullable', 'array', 'max:20']];

        foreach (array_keys($this->input('integrantes') ?? []) as $i) {
            $base = "integrantes.{$i}.";
            $aporta = $this->boolean($base.'aporta_ingresos');

            $reglas += [
                $base.'id' => ['nullable', Rule::in($this->inscripcion()->integrantes()->pluck('id'))],
                $base.'vinculo' => ['required', Rule::enum(Vinculo::class)],
                $base.'aporta_ingresos' => ['nullable', 'boolean'],
            ];
            $reglas += $this->reglasDePersona($base);
            $reglas += $this->reglasDeArchivos('integrante', $base);

            if ($aporta) {
                $reglas += $this->reglasDeIngresos($base, true);
            }
        }

        return $reglas;
    }

    /** @return array<string, mixed> */
    private function reglasDeIngresos(string $base = '', bool $obligatorio = false): array
    {
        $hayAlgo = $obligatorio || collect(['tipo', 'monto_mensual', 'antiguedad_meses'])
            ->contains(fn ($campo) => filled($this->input($base.$campo)));
        $requerido = $hayAlgo ? 'required' : 'nullable';

        return [
            $base.'tipo' => [$requerido, Rule::enum(TipoIngreso::class)],
            $base.'monto_mensual' => [$requerido, 'numeric', 'min:0', 'max:9999999999'],
            $base.'antiguedad_meses' => ['nullable', 'integer', 'min:0', 'max:1200'],
        ];
    }

    /**
     * Formato y peso de cada archivo, según su tipo de documento (`tipos_documento`).
     *
     * @return array<string, mixed>
     */
    private function reglasDeArchivos(string $grupo, string $base = ''): array
    {
        $tipos = TipoDocumento::all()->keyBy('codigo');
        $reglas = [];

        foreach (CargaInscripcionService::DOCUMENTOS[$grupo] as $campo => [$codigo, $cantidad]) {
            $tipo = $tipos[$codigo] ?? null;

            if (! $tipo) {
                continue;
            }

            $archivo = ['nullable', 'file', 'mimes:'.$tipo->formatos, function (string $atributo, mixed $valor, Closure $fallar) use ($tipo) {
                if (! $valor instanceof UploadedFile || ! $valor->isValid()) {
                    return;
                }

                $maximo = $valor->getMimeType() === 'application/pdf' ? $tipo->max_kb : (int) config('loteo.documentos.foto_max_kb');

                if ($valor->getSize() > $maximo * 1024) {
                    $fallar("El archivo de «{$tipo->nombre}» pesa demasiado: el máximo es ".round($maximo / 1024).' MB.');
                }
            }];

            if ($cantidad > 1) {
                $reglas[$base.$campo] = ['nullable', 'array', 'max:'.$cantidad];
                $reglas[$base.$campo.'.*'] = $archivo;
            } else {
                $reglas[$base.$campo] = $archivo;
            }
        }

        return $reglas;
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->quitaFiador()) {
                return;
            }

            match ($this->paso()) {
                PasoInscripcion::Datos => $this->revisarSolicitante($validator),
                PasoInscripcion::GrupoFamiliar => $this->revisarGrupo($validator),
                PasoInscripcion::Fiador => $this->hayFiador() ? $this->revisarFiador($validator) : null,
                default => null,
            };
        }];
    }

    private function revisarSolicitante(Validator $validator): void
    {
        $inscripcion = $this->inscripcion();
        $otra = Persona::where('dni', $this->input('dni'))->whereKeyNot($inscripcion->solicitante_id ?? 0)->first();

        if (! $otra) {
            return;
        }

        if ($inscripcion->solicitante_id !== null) {
            $validator->errors()->add('dni', 'Ese DNI ya está cargado para otra persona.');

            return;
        }

        $repetida = $otra->inscripciones()->where('convocatoria_id', $inscripcion->convocatoria_id)->first();

        if ($repetida) {
            $validator->errors()->add('dni', "Esa persona ya tiene una inscripción en esta convocatoria: la #{$repetida->id}.");
        }
    }

    private function revisarGrupo(Validator $validator): void
    {
        $vistos = [$this->inscripcion()->solicitante?->dni];
        $actuales = $this->inscripcion()->integrantes()->with('persona')->get()->keyBy('id');

        foreach ($this->input('integrantes') ?? [] as $i => $fila) {
            $campo = "integrantes.{$i}.dni";

            if (in_array($fila['dni'], $vistos, true)) {
                $validator->errors()->add($campo, 'Ese DNI es el del solicitante o ya está en otro integrante.');
            }

            $vistos[] = $fila['dni'];
            $this->revisarCambioDeDni($validator, $campo, $actuales[$fila['id'] ?? 0]?->persona ?? null);
        }
    }

    private function revisarFiador(Validator $validator): void
    {
        if ($this->input('fiador_dni') === $this->inscripcion()->solicitante?->dni) {
            $validator->errors()->add('fiador_dni', 'El fiador no puede ser el mismo solicitante.');
        }

        $this->revisarCambioDeDni($validator, 'fiador_dni', $this->inscripcion()->garante);
    }

    /** Cambiar el DNI corrige a la misma persona: no sirve para reemplazarla por otra. */
    private function revisarCambioDeDni(Validator $validator, string $campo, ?Persona $actual): void
    {
        $dni = $this->input($campo);

        if (! $actual || $actual->dni === $dni) {
            return;
        }

        if ($actual->usuario_id !== null) {
            $validator->errors()->add($campo, 'Esta persona tiene cuenta web: su DNI se corrige desde su perfil. Si es otra persona, quitala y cargá la nueva.');
        } elseif (Persona::where('dni', $dni)->exists()) {
            $validator->errors()->add($campo, 'Ese DNI ya está cargado para otra persona. Si querés reemplazarla, quitala primero y cargá la nueva.');
        }
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $ingresos = ['tipo' => 'tipo de ingreso', 'monto_mensual' => 'ingreso mensual', 'antiguedad_meses' => 'antigüedad'];
        $nombres = $this->nombresDePersona() + $this->nombresDePersona('fiador_', 'del fiador') + $ingresos
            + ['acepta_pliego' => 'aceptación del pliego', 'mensaje_oficina' => 'observaciones'];

        foreach (CargaInscripcionService::DOCUMENTOS as $grupo) {
            foreach (array_keys($grupo) as $campo) {
                $nombres[$campo] = $nombres[$campo.'.*'] = 'archivo de '.str_replace('_', ' ', $campo);
            }
        }

        foreach (array_keys($this->input('integrantes') ?? []) as $posicion => $i) {
            $deQuien = 'del integrante '.($posicion + 1);
            $nombres += $this->nombresDePersona("integrantes.{$i}.", $deQuien);
            $nombres["integrantes.{$i}.vinculo"] = 'vínculo '.$deQuien;

            foreach ($ingresos as $campo => $nombre) {
                $nombres["integrantes.{$i}.{$campo}"] = $nombre.' '.$deQuien;
            }

            foreach (array_keys(CargaInscripcionService::DOCUMENTOS['integrante']) as $campo) {
                $nombres["integrantes.{$i}.{$campo}"] = 'archivo de '.str_replace('_', ' ', $campo).' '.$deQuien;
            }
        }

        return $nombres;
    }

    /** "$ 850.000,50" → "850000.50". Lo que no se entiende queda igual, para que falle la validación. */
    private function monto(mixed $valor): ?string
    {
        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        $valor = preg_replace('/[\s$]/', '', $valor);

        if (str_contains($valor, ',')) {
            return str_replace(',', '.', str_replace('.', '', $valor));
        }

        return preg_match('/^\d{1,3}(\.\d{3})+$/', $valor) ? str_replace('.', '', $valor) : $valor;
    }
}
