<?php

namespace App\Enums;

use App\Models\Scholarship;

/**
 * Reglas de cada beca: definen cómo se arma el formulario.
 *
 * El valor es el `code` de la tabla `scholarships`.
 */
enum ScholarshipType: string
{
    case Estudio = 'study';
    case Transporte = 'transport';

    public static function fromScholarship(Scholarship $scholarship): self
    {
        return self::from($scholarship->code);
    }

    /**
     * Regla que rige cuando el alumno pide varias becas: la de Estudio, que es la que pide más.
     *
     * @param  iterable<self>  $types
     */
    public static function governing(iterable $types): ?self
    {
        $governing = null;

        foreach ($types as $type) {
            if ($type === self::Estudio) {
                return $type;
            }

            $governing = $type;
        }

        return $governing;
    }

    public function label(): string
    {
        return match ($this) {
            self::Estudio => 'Beca de Estudio',
            self::Transporte => 'Beca de Transporte',
        };
    }

    /**
     * Cuántos progenitores o responsables hay que cargar.
     * Estudio: madre y padre, siempre. Transporte: uno, solo si el alumno es menor de edad.
     */
    public function parentsToLoad(bool $applicantIsMinor): int
    {
        return match ($this) {
            self::Estudio => 2,
            self::Transporte => $applicantIsMinor ? 1 : 0,
        };
    }

    /**
     * Vínculos válidos para los progenitores de esta beca.
     *
     * @return list<HouseholdRelationship>
     */
    public function parentRelationships(): array
    {
        return match ($this) {
            self::Estudio => [HouseholdRelationship::Madre, HouseholdRelationship::Padre],
            self::Transporte => [
                HouseholdRelationship::Madre,
                HouseholdRelationship::Padre,
                HouseholdRelationship::Responsable,
            ],
        };
    }

    /**
     * Los "casilleros" del formulario donde se carga un familiar: uno por pantalla.
     * Estudio: madre y padre. Transporte: un responsable, solo si el alumno es menor
     * (ahí el alumno elige si es madre, padre o responsable).
     *
     * @return list<HouseholdRelationship>
     */
    public function vinculosAPedir(bool $alumnoEsMenor): array
    {
        return match ($this) {
            self::Estudio => [HouseholdRelationship::Madre, HouseholdRelationship::Padre],
            self::Transporte => $alumnoEsMenor ? [HouseholdRelationship::Responsable] : [],
        };
    }

    /** Ocupación, ingresos y recibo o negativa de ANSES de los padres. */
    public function asksParentIncome(): bool
    {
        return $this === self::Estudio;
    }

    /** Madre o padre inexistente o fallecido (declaración jurada o acta). */
    public function allowsMissingParent(): bool
    {
        return $this === self::Estudio;
    }

    /** El alumno puede cargar sus hijos (sin tope). Hoy solo en Estudio. */
    public function pideHijos(): bool
    {
        return $this === self::Estudio;
    }

    /** En "Estudios" se pide además el año que cursa y la ciudad del establecimiento. Hoy solo en Estudio. */
    public function pideAnioYCiudad(): bool
    {
        return $this === self::Estudio;
    }

    /** Paso "Extra": vivienda, vehículo, ocupación e ingresos del alumno. Hoy solo en Estudio. */
    public function pideDatosExtra(): bool
    {
        return $this === self::Estudio;
    }

    /** En "Estudios" se pide el valor del pasaje. Hoy solo en Transporte. */
    public function pideValorDelPasaje(): bool
    {
        return $this === self::Transporte;
    }

    /** Seguimiento de mitad de año. */
    public function hasFollowUp(): bool
    {
        return $this === self::Estudio;
    }
}
