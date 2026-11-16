<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Models\Call;
use App\Models\Inscription;
use Generator;
use Illuminate\Database\Eloquent\Builder;

/**
 * El informe de inscripciones de la convocatoria actual (Excel): una fila por inscripción enviada, con los datos para
 * contactar al alumno, sus estudios, el estado de cada beca y el estado de su cuenta de cobro. Sirve para informes
 * ("todos los que se inscribieron"), para sacar las aprobadas o las que piden las dos becas. No lleva ningún CBU
 * (para pagar está la exportación de cuentas) ni ingresos ni datos de la familia.
 *
 * Filtros (todos opcionales; sin filtros salen todas las enviadas, en cualquier estado):
 *  - beca:   `study`, `transport` o `ambas` (las que pidieron las dos becas).
 *  - estado: un estado de `ScholarshipStatus::enviadas()`. Con una beca elegida es el estado de esa beca; con
 *            `ambas`, las dos becas tienen que estar en ese estado; sin beca, alcanza con que alguna lo esté.
 *  - cuenta: `con` (tiene una cuenta que sirve) o `sin` (no cargó ninguna, o se la rechazaron).
 *
 * Dónde tocar: las columnas, en `CABECERAS` y `fila()`; qué entra, en `consulta()`.
 */
class ExportacionInscripcionesService
{
    /** Los títulos de las columnas, en el orden de `fila()`. */
    public const CABECERAS = [
        'Inscripción',
        'DNI',
        'CUIL',
        'Apellido',
        'Nombre',
        'Email',
        'Teléfono',
        'Ciudad donde vive',
        'Institución',
        'Carrera',
        'Año que cursa',
        'Ciudad donde estudia',
        'Beca de Estudio',
        'Beca de Transporte',
        'Enviada el',
        'Cuenta de cobro',
    ];

    private const DE_A = 200;

    /**
     * ¿Cuántas filas tendría el archivo?
     *
     * @param  array{beca?: string, estado?: string, cuenta?: string}  $filtros
     */
    public function contar(array $filtros): int
    {
        return $this->consulta($filtros)?->count() ?? 0;
    }

    /**
     * Las filas, una por una (sin cargar todo en memoria), en el orden de `CABECERAS`.
     *
     * @param  array{beca?: string, estado?: string, cuenta?: string}  $filtros
     * @return Generator<int, list<string>>
     */
    public function filas(array $filtros): Generator
    {
        $consulta = $this->consulta($filtros);

        if ($consulta === null) {
            return;
        }

        $consulta->with(['applicant.user', 'institution', 'paymentAccount', 'scholarships.scholarship']);

        foreach ($consulta->lazyById(self::DE_A, 'inscriptions.id', 'id') as $inscripcion) {
            yield $this->fila($inscripcion);
        }
    }

    /**
     * @param  array{beca?: string, estado?: string, cuenta?: string}  $filtros
     * @return Builder<Inscription>|null null si no hay convocatoria actual
     */
    private function consulta(array $filtros): ?Builder
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return null;
        }

        $consulta = Inscription::query()
            ->where('call_id', $convocatoria->id)
            ->enviada();

        $estados = isset($filtros['estado'])
            ? [$filtros['estado']]
            : array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas());

        // Cada beca que cuente (la elegida, las dos si es "ambas", o cualquiera) tiene que estar en uno de esos estados.
        $codigos = match ($filtros['beca'] ?? null) {
            'ambas' => array_map(fn (ScholarshipType $tipo) => $tipo->value, ScholarshipType::cases()),
            null => [null],
            default => [$filtros['beca']],
        };

        foreach ($codigos as $codigo) {
            $consulta->whereHas('scholarships', function (Builder $becas) use ($codigo, $estados) {
                $becas->whereIn('status', $estados);

                if ($codigo !== null) {
                    $becas->whereHas('scholarship', fn (Builder $beca) => $beca->where('code', $codigo));
                }
            });
        }

        if (($filtros['cuenta'] ?? null) === 'con') {
            $consulta->whereHas('paymentAccount', fn (Builder $cuenta) => $cuenta->where('status', '!=', AccountStatus::Rechazada->value));
        }

        if (($filtros['cuenta'] ?? null) === 'sin') {
            $consulta->where(fn (Builder $sinCuenta) => $sinCuenta
                ->whereNull('payment_account_id')
                ->orWhereHas('paymentAccount', fn (Builder $cuenta) => $cuenta->where('status', AccountStatus::Rechazada->value)));
        }

        return $consulta;
    }

    /**
     * @return list<string>
     */
    private function fila(Inscription $inscripcion): array
    {
        $persona = $inscripcion->applicant;

        return [
            $inscripcion->reference,
            $persona->document_number,
            (string) $persona->cuil,
            (string) $persona->last_name,
            (string) $persona->first_name,
            (string) ($persona->user?->email ?? $persona->email),
            (string) $persona->phone,
            (string) $persona->city,
            (string) $inscripcion->institution?->name,
            (string) $inscripcion->career,
            (string) $inscripcion->career_year,
            (string) $inscripcion->establishment_city,
            $this->estadoDe($inscripcion, ScholarshipType::Estudio),
            $this->estadoDe($inscripcion, ScholarshipType::Transporte),
            $inscripcion->submitted_at?->format('d/m/Y') ?? '',
            $this->cuenta($inscripcion),
        ];
    }

    /** El estado de esa beca, o vacío si no la pidió. */
    private function estadoDe(Inscription $inscripcion, ScholarshipType $tipo): string
    {
        $pedida = $inscripcion->scholarships->first(fn ($beca) => $beca->scholarship->code === $tipo->value);

        return $pedida?->status->label() ?? '';
    }

    private function cuenta(Inscription $inscripcion): string
    {
        return $inscripcion->paymentAccount?->status->label() ?? 'Sin cargar';
    }
}
