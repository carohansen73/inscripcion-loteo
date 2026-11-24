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
 * Dónde tocar: las columnas, en `columnas()`; qué entra, en `consulta()`.
 */
class ExportacionInscripcionesService
{
    /**
     * Los títulos de las columnas del informe. Con una sola beca (`study` o `transport`) lleva solo los datos de esa
     * beca; sin beca, o con `ambas`, lleva los de las dos.
     *
     * @return list<string>
     */
    public function cabeceras(?string $beca = null): array
    {
        return array_keys($this->columnas($this->tipoDe($beca)));
    }

    /**
     * Las columnas, en orden: título => cómo se saca el dato de la inscripción. Es el único lugar donde se define qué
     * lleva el informe (dónde tocar para agregar o sacar una columna).
     *
     * @return array<string, callable(Inscription): string>
     */
    private function columnas(?ScholarshipType $tipo): array
    {
        $comunes = [
            'Inscripción' => fn (Inscription $i) => (string) $i->reference,
            'DNI' => fn (Inscription $i) => (string) $i->applicant->document_number,
            'CUIL' => fn (Inscription $i) => (string) $i->applicant->cuil,
            'Apellido' => fn (Inscription $i) => (string) $i->applicant->last_name,
            'Nombre' => fn (Inscription $i) => (string) $i->applicant->first_name,
            'Email' => fn (Inscription $i) => (string) ($i->applicant->user?->email ?? $i->applicant->email),
            'Teléfono' => fn (Inscription $i) => (string) $i->applicant->phone,
            'Ciudad donde vive' => fn (Inscription $i) => (string) $i->applicant->city,
            'Institución' => fn (Inscription $i) => (string) $i->institution?->name,
            'Carrera' => fn (Inscription $i) => (string) $i->career,
        ];

        // Lo que es solo de Estudio (año y ciudad donde estudia) o solo de Transporte (valor del pasaje).
        $deEstudio = [
            'Año que cursa' => fn (Inscription $i) => (string) $i->career_year,
            'Ciudad donde estudia' => fn (Inscription $i) => (string) $i->establishment_city,
        ];
        $deTransporte = [
            'Valor del pasaje (por viaje)' => fn (Inscription $i) => $i->ticket_price === null ? '' : number_format((float) $i->ticket_price, 2, ',', '.'),
        ];

        $final = [
            'Enviada el' => fn (Inscription $i) => $i->submitted_at?->format('d/m/Y') ?? '',
            'Cuenta de cobro' => fn (Inscription $i) => $this->cuenta($i),
        ];

        return match ($tipo) {
            ScholarshipType::Estudio => $comunes + $deEstudio
                + ['Beca de Estudio' => fn (Inscription $i) => $this->estadoDe($i, ScholarshipType::Estudio)] + $final,
            ScholarshipType::Transporte => $comunes + $deTransporte
                + ['Beca de Transporte' => fn (Inscription $i) => $this->estadoDe($i, ScholarshipType::Transporte)] + $final,
            null => $comunes + $deEstudio
                + [
                    'Beca de Estudio' => fn (Inscription $i) => $this->estadoDe($i, ScholarshipType::Estudio),
                    'Beca de Transporte' => fn (Inscription $i) => $this->estadoDe($i, ScholarshipType::Transporte),
                ] + $final,
        };
    }

    /** `study` y `transport` son una beca; cualquier otra cosa (nada o `ambas`) es el informe con las dos. */
    private function tipoDe(?string $beca): ?ScholarshipType
    {
        return $beca === null || $beca === 'ambas' ? null : ScholarshipType::tryFrom($beca);
    }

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
     * Las filas, una por una (sin cargar todo en memoria), en el orden de `cabeceras()`.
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

        $columnas = $this->columnas($this->tipoDe($filtros['beca'] ?? null));

        foreach ($consulta->lazyById(self::DE_A, 'inscriptions.id', 'id') as $inscripcion) {
            yield array_map(fn (callable $dato) => $dato($inscripcion), array_values($columnas));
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
