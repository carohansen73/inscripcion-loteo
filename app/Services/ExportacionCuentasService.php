<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\DocumentSubject;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use Generator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lo que se pasa al sistema de subsidios para pagar: una fila por inscripción de la convocatoria actual que tiene
 * alguna beca aprobada y una cuenta de cobro vigente, con los datos del alumno, las becas aprobadas, los datos del
 * titular y el CBU (en claro: es lo que necesita el otro sistema).
 *
 * Qué entra: las cuentas vigentes, VERIFICADAS O NO (la verificación es a pedido, no un requisito). Quedan afuera
 * las rechazadas (no sirven para pagar) y las inscripciones sin cuenta (ver `AprobadasSinCuentaService`). La cuenta
 * es una sola por inscripción, así que cada alumno aparece una vez aunque tenga Estudio y Transporte; las cuentas
 * viejas que reemplazó nunca van.
 *
 * Dónde tocar: las columnas, en `CABECERAS` y `fila()`; qué entra, en `consulta()`.
 */
class ExportacionCuentasService
{
    /** Los títulos de las columnas, en el orden de `fila()`. */
    public const CABECERAS = [
        'Inscripción',
        'DNI del alumno',
        'CUIL del alumno',
        'Apellido del alumno',
        'Nombre del alumno',
        'Becas aprobadas',
        'DNI del titular',
        'CUIL del titular',
        'Apellido del titular',
        'Nombre del titular',
        'Vínculo del titular',
        'CBU',
        'Estado de la cuenta',
        'Cuenta cargada el',
    ];

    private const DE_A = 200;

    /**
     * ¿Cuántas filas tendría la exportación?
     */
    public function contar(?string $beca = null): int
    {
        return $this->consulta($beca)?->count() ?? 0;
    }

    /**
     * Las filas, una por una (sin cargar todo en memoria). Cada fila es una lista de textos, en el orden de `CABECERAS`.
     *
     * @return Generator<int, list<string>>
     */
    public function filas(?string $beca = null): Generator
    {
        $consulta = $this->consulta($beca);

        if ($consulta === null) {
            return;
        }

        $consulta
            ->with([
                'applicant',
                'paymentAccount.person',
                'householdMembers',
                'scholarships' => fn ($becas) => $becas
                    ->where('status', ScholarshipStatus::Aprobada->value)
                    ->with('scholarship'),
            ]);

        foreach ($consulta->lazyById(self::DE_A, 'inscriptions.id', 'id') as $inscripcion) {
            yield $this->fila($inscripcion);
        }
    }

    /**
     * @return Builder<Inscription>|null null si no hay convocatoria actual
     */
    private function consulta(?string $beca): ?Builder
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return null;
        }

        return Inscription::query()
            ->where('call_id', $convocatoria->id)
            ->whereHas('paymentAccount', fn (Builder $cuenta) => $cuenta->where('status', '!=', AccountStatus::Rechazada->value))
            ->whereHas('scholarships', function (Builder $becas) use ($beca) {
                $becas->where('status', ScholarshipStatus::Aprobada->value);

                if ($beca !== null) {
                    $becas->whereHas('scholarship', fn (Builder $tipo) => $tipo->where('code', $beca));
                }
            });
    }

    /**
     * @return list<string>
     */
    private function fila(Inscription $inscripcion): array
    {
        $alumno = $inscripcion->applicant;
        $cuenta = $inscripcion->paymentAccount;
        $titular = $cuenta->person;

        return [
            $inscripcion->reference,
            $alumno->document_number,
            (string) $alumno->cuil,
            $this->texto($alumno->last_name),
            $this->texto($alumno->first_name),
            $this->texto($inscripcion->scholarships->map(fn ($pedida) => $pedida->scholarship->name)->implode(', ')),
            $titular->document_number,
            (string) $titular->cuil,
            $this->texto($titular->last_name),
            $this->texto($titular->first_name),
            $this->vinculo($inscripcion, $titular->id),
            $cuenta->cbu,
            $cuenta->status->label(),
            $cuenta->created_at->format('d/m/Y'),
        ];
    }

    /**
     * Qué es el titular del alumno: "Alumno", "Madre" o "Padre". Son valores fijos y simples (no las etiquetas largas de
     * la pantalla, como "Madre o tutora"), para que el otro sistema los pueda leer siempre igual.
     */
    private function vinculo(Inscription $inscripcion, int $personaId): string
    {
        if ($personaId === $inscripcion->applicant_person_id) {
            return ucfirst(DocumentSubject::Alumno->value);
        }

        $miembro = $inscripcion->householdMembers->first(fn ($miembro) => $miembro->person_id === $personaId);

        return $miembro === null ? '' : ucfirst(DocumentSubject::from($miembro->relationship->value)->value);
    }

    /**
     * Los textos que escribió el alumno (nombres) pasan por acá: si empiezan con =, +, - o @ Excel los tomaría
     * como una fórmula, así que se les antepone un apóstrofe.
     */
    private function texto(?string $texto): string
    {
        $texto = (string) $texto;

        return $texto !== '' && str_contains("=+-@\t\r", $texto[0]) ? "'".$texto : $texto;
    }
}
