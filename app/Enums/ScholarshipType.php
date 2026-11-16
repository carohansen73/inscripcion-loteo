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
     * A quién y en qué paso del formulario se puede pedir un documento en esta beca: las únicas combinaciones que la
     * pantalla de requisitos ofrece, porque son las que el formulario realmente tiene (por ejemplo, "madre" solo existe
     * en el paso de la madre; en Transporte, madre y padre se cargan en el paso "progenitor").
     *
     * @return list<array{sujeto: DocumentSubject, paso: FormStep}>
     */
    public function lugaresParaDocumentos(): array
    {
        return match ($this) {
            self::Estudio => [
                ['sujeto' => DocumentSubject::Alumno, 'paso' => FormStep::Identidad],
                ['sujeto' => DocumentSubject::Alumno, 'paso' => FormStep::Estudios],
                ['sujeto' => DocumentSubject::Alumno, 'paso' => FormStep::Extra],
                ['sujeto' => DocumentSubject::Hijo, 'paso' => FormStep::Identidad],
                ['sujeto' => DocumentSubject::Madre, 'paso' => FormStep::Madre],
                ['sujeto' => DocumentSubject::Padre, 'paso' => FormStep::Padre],
            ],
            self::Transporte => [
                ['sujeto' => DocumentSubject::Alumno, 'paso' => FormStep::Identidad],
                ['sujeto' => DocumentSubject::Alumno, 'paso' => FormStep::Estudios],
                ['sujeto' => DocumentSubject::Madre, 'paso' => FormStep::Progenitor],
                ['sujeto' => DocumentSubject::Padre, 'paso' => FormStep::Progenitor],
            ],
        };
    }

    /**
     * ¿Se puede pedir un documento a ese sujeto en ese paso de esta beca?
     */
    public function admiteDocumentoEn(DocumentSubject $sujeto, FormStep $paso): bool
    {
        foreach ($this->lugaresParaDocumentos() as $lugar) {
            if ($lugar['sujeto'] === $sujeto && $lugar['paso'] === $paso) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cuántos progenitores (madre o padre) hay que cargar.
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
     * Los "casilleros" del formulario donde se carga un familiar: uno por pantalla.
     * Estudio: madre y padre. Transporte: un solo casillero, solo si el alumno es menor de edad
     * (ahí el alumno elige si carga a su madre o a su padre; ver `FamilySlot`).
     *
     * @return list<FamilySlot>
     */
    public function casillerosAPedir(bool $alumnoEsMenor): array
    {
        return match ($this) {
            self::Estudio => [FamilySlot::Madre, FamilySlot::Padre],
            self::Transporte => $alumnoEsMenor ? [FamilySlot::Progenitor] : [],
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

    /**
     * La cuenta de cobro tiene que ser de la madre o del padre (o tutora o tutor) si el alumno es menor.
     * Hoy solo en Transporte; en Estudio el alumno puede ser el titular aunque sea menor.
     */
    public function cuentaDebeSerDeProgenitorSiEsMenor(): bool
    {
        return $this === self::Transporte;
    }

    /** Seguimiento de mitad de año. */
    public function hasFollowUp(): bool
    {
        return $this === self::Estudio;
    }
}
