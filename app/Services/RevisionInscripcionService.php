<?php

namespace App\Services;

use App\Enums\EstadoDocumento;
use App\Enums\PasoInscripcion;
use App\Enums\TipoIngreso;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use Illuminate\Support\Collection;

/**
 * Qué le falta a una inscripción para poder enviarse, agrupado por paso.
 *
 * Dónde tocar: las listas de documentos obligatorios están en config/loteo.php (`obligatorios`). El comprobante
 * de ingresos depende del tipo de trabajo (`documentoDeIngresos`).
 */
class RevisionInscripcionService
{
    private const DATOS_OBLIGATORIOS = [
        'cuil', 'nombre', 'apellido', 'fecha_nacimiento', 'nacionalidad', 'estado_civil', 'telefono', 'calle', 'numero', 'localidad',
    ];

    private Collection $documentos;

    private Collection $ingresos;

    private Collection $nombres;

    /** @return array<string, list<string>> paso => lo que falta (vacío = paso completo) */
    public function faltantes(Inscripcion $inscripcion): array
    {
        // Los rechazados por la oficina no cuentan: hay que volver a subirlos.
        $this->documentos = $inscripcion->documentos()->where('estado', '!=', EstadoDocumento::Rechazado)->with('tipo')->get();
        $this->ingresos = $inscripcion->ingresos()->get();
        $this->nombres = TipoDocumento::pluck('nombre', 'codigo');

        return [
            PasoInscripcion::Datos->value => $this->datos($inscripcion->solicitante),
            PasoInscripcion::GrupoFamiliar->value => $this->grupoFamiliar($inscripcion),
            PasoInscripcion::Ingresos->value => $this->ingresosPropios($inscripcion->solicitante),
            PasoInscripcion::Fiador->value => $this->fiador($inscripcion->garante),
            PasoInscripcion::Declaraciones->value => $this->sinSubir($inscripcion->solicitante, config('loteo.obligatorios.declaraciones')),
        ];
    }

    private function datos(Persona $persona): array
    {
        $faltan = [];

        if (collect(self::DATOS_OBLIGATORIOS)->contains(fn (string $campo) => blank($persona->{$campo}))) {
            $faltan[] = 'Completar y guardar tus datos.';
        } elseif ($persona->edad() < config('loteo.edad_minima') || $persona->edad() > config('loteo.edad_maxima')) {
            $faltan[] = 'Tu edad no está dentro de la permitida.';
        }

        // La residencia es solo si el DNI no la acredita, pero si se presenta son dos comprobantes.
        if ($this->cuantos($persona, 'residencia') === 1) {
            $faltan[] = 'Constancia de residencia: falta el segundo comprobante.';
        }

        return array_merge($faltan, $this->sinSubir($persona, config('loteo.obligatorios.identidad')));
    }

    private function grupoFamiliar(Inscripcion $inscripcion): array
    {
        $integrantes = $inscripcion->integrantes()->with('persona')->orderBy('id')->get();

        if ($integrantes->isEmpty()) {
            return config('loteo.grupo_familiar_obligatorio') ? ['Cargar tu grupo familiar.'] : [];
        }

        return $integrantes->flatMap(function ($integrante) use ($inscripcion) {
            $persona = $integrante->persona;
            $faltan = $this->sinSubir($persona, config('loteo.obligatorios.identidad'));

            $deMenor = array_filter(['alumno_regular', 'ddjj_excepcion'], fn (string $codigo) => $persona->admiteDocumento($codigo, $inscripcion));
            $faltan = array_merge($faltan, $this->sinSubir($persona, $deMenor));

            if ($integrante->aporta_ingresos) {
                $faltan = array_merge($faltan, $this->sinSubir($persona, $this->documentoDeIngresos($persona)));
            }

            return array_map(fn (string $falta) => $persona->nombre_completo.': '.$falta, $faltan);
        })->all();
    }

    private function ingresosPropios(Persona $persona): array
    {
        if ($this->ingresos->where('persona_id', $persona->id)->isEmpty()) {
            return ['Cargar al menos un ingreso.'];
        }

        return $this->sinSubir($persona, $this->documentoDeIngresos($persona));
    }

    private function fiador(?Persona $fiador): array
    {
        if (! $fiador) {
            return ['Cargar los datos de tu fiador.'];
        }

        $faltan = $this->ingresos->where('persona_id', $fiador->id)->isEmpty() ? ['Cargar los ingresos del fiador.'] : [];

        return array_merge($faltan, $this->sinSubir($fiador, [...config('loteo.obligatorios.identidad'), 'certificacion_ingresos']));
    }

    /** Trabajo informal: planilla de testigos. Los demás: certificación de ingresos. */
    private function documentoDeIngresos(Persona $persona): array
    {
        return $this->ingresos->where('persona_id', $persona->id)
            ->map(fn ($ingreso) => $ingreso->tipo === TipoIngreso::Informal ? 'planilla_testigos' : 'certificacion_ingresos')
            ->unique()->values()->all();
    }

    private function sinSubir(Persona $persona, array $codigos): array
    {
        return collect($codigos)
            ->filter(fn (string $codigo) => $this->cuantos($persona, $codigo) === 0)
            ->map(fn (string $codigo) => 'Subir: '.$this->nombres->get($codigo, $codigo).'.')
            ->values()->all();
    }

    private function cuantos(Persona $persona, string $codigo): int
    {
        return $this->documentos->where('persona_id', $persona->id)->where('tipo.codigo', $codigo)->count();
    }
}
