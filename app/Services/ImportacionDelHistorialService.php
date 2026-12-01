<?php

namespace App\Services;

use App\Enums\ScholarshipType;
use App\Models\ScholarshipHistory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Pasa las becas APROBADAS del sitio viejo a la tabla `scholarship_history` (el historial que ven los administradores).
 * Se usa una sola vez, desde `php artisan becas:importar-historial`, y se puede repetir sin duplicar nada: la clave es
 * (DNI, año, tipo de beca).
 *
 * De dónde sale cada año (el que se guarda es el año en que COBRARON la beca):
 *   - `inscriptions_bkp` es la copia que se hacía al terminar cada año, en tres tandas. NO se puede usar `created_at`
 *     para saber el año, porque al renovar se copiaba el de la inscripción anterior. Lo que separa las tandas es el `id`
 *     (las filas de cada tanda se insertaron juntas): ver las dos constantes de abajo.
 *   - `inscriptions` y `transport_inscriptions` (las vigentes en el sitio viejo) son la beca 2026.
 * Si en la misma tanda un alumno aparece más de una vez, se queda la que se modificó último.
 *
 * Dónde tocar: qué columnas se leen, en `filaDeHistorial`; qué se guarda de respaldo, en `respaldoDeLaFila`; los años,
 * en las constantes de abajo.
 */
class ImportacionDelHistorialService
{
    /** Última fila de `inscriptions_bkp` de la tanda que cobró en 2023 (ids 1 a 375). */
    private const ULTIMO_ID_DE_LA_TANDA_2023 = 375;

    /** Última fila de la tanda que cobró en 2024 (ids 376 a 1216). Lo que viene después cobró en 2025. */
    private const ULTIMO_ID_DE_LA_TANDA_2024 = 1216;

    /** Año de la beca de las inscripciones vigentes en el sitio viejo. */
    private const ANIO_DE_LO_VIGENTE = 2026;

    private const ESTADO_APROBADO = 'Aceptada';

    private const FILAS_POR_TANDA_AL_GUARDAR = 500;

    /**
     * Lee la base vieja y guarda el historial. Con `$simular` no escribe nada: solo cuenta.
     *
     * @return array{
     *     leidas: int,
     *     sin_dni: int,
     *     repetidas: int,
     *     a_guardar: int,
     *     por_anio_y_tipo: array<string, int>,
     * }
     */
    public function importar(ConnectionInterface $viejo, bool $simular = false): array
    {
        $sinDni = 0;
        $leidas = 0;
        $filas = [];

        foreach ($this->filasAprobadasDelSitioViejo($viejo) as [$origen, $anio, $tipo]) {
            $leidas++;

            $fila = $this->filaDeHistorial($origen, $anio, $tipo);

            if ($fila === null) {
                $sinDni++;

                continue;
            }

            $clave = $fila['document_number'].'|'.$fila['year'].'|'.$fila['type'];

            // Si ya había una del mismo alumno, año y beca, gana la que se modificó último.
            $yaGuardada = $filas[$clave] ?? null;
            if ($yaGuardada === null || $fila['modificada'] >= $yaGuardada['modificada']) {
                $filas[$clave] = $fila;
            }
        }

        $porAnioYTipo = [];
        foreach ($filas as $fila) {
            $nombre = $fila['year'].' '.$fila['type'];
            $porAnioYTipo[$nombre] = ($porAnioYTipo[$nombre] ?? 0) + 1;
        }
        ksort($porAnioYTipo);

        if (! $simular) {
            $this->guardar(array_values($filas));
        }

        return [
            'leidas' => $leidas,
            'sin_dni' => $sinDni,
            'repetidas' => $leidas - $sinDni - count($filas),
            'a_guardar' => count($filas),
            'por_anio_y_tipo' => $porAnioYTipo,
        ];
    }

    /**
     * Las tres tablas del sitio viejo, solo las aprobadas, con el año y el tipo de beca que le toca a cada fila.
     *
     * @return \Generator<int, array{0: object, 1: int, 2: ScholarshipType}>
     */
    private function filasAprobadasDelSitioViejo(ConnectionInterface $viejo): \Generator
    {
        foreach ($viejo->table('inscriptions_bkp')->where('status', self::ESTADO_APROBADO)->orderBy('id')->cursor() as $origen) {
            $tipo = $origen->inscription_type === 'T' ? ScholarshipType::Transporte : ScholarshipType::Estudio;

            yield [$origen, $this->anioDeLaTanda((int) $origen->id), $tipo];
        }

        foreach ($viejo->table('inscriptions')->where('status', self::ESTADO_APROBADO)->orderBy('id')->cursor() as $origen) {
            yield [$origen, self::ANIO_DE_LO_VIGENTE, ScholarshipType::Estudio];
        }

        foreach ($viejo->table('transport_inscriptions')->where('status', self::ESTADO_APROBADO)->orderBy('id')->cursor() as $origen) {
            yield [$origen, self::ANIO_DE_LO_VIGENTE, ScholarshipType::Transporte];
        }
    }

    private function anioDeLaTanda(int $idDelBackup): int
    {
        if ($idDelBackup <= self::ULTIMO_ID_DE_LA_TANDA_2023) {
            return 2023;
        }

        if ($idDelBackup <= self::ULTIMO_ID_DE_LA_TANDA_2024) {
            return 2024;
        }

        return 2025;
    }

    /**
     * Una fila del sitio viejo, con las columnas de la tabla nueva. Devuelve null si no tiene DNI (no hay forma de
     * enlazarla con una persona).
     *
     * @return array<string, mixed>|null
     */
    private function filaDeHistorial(object $origen, int $anio, ScholarshipType $tipo): ?array
    {
        $dni = preg_replace('/\D/', '', (string) $this->texto($origen, 'document_number'));

        if ($dni === '') {
            return null;
        }

        $respaldo = $this->respaldoDeLaFila($origen);
        $ahora = now();

        return [
            'document_number' => substr($dni, 0, 20),
            'cuil' => substr((string) preg_replace('/\D/', '', (string) $this->texto($origen, 'cuil')), 0, 13) ?: null,
            'first_name' => $this->texto($origen, 'name'),
            'last_name' => $this->texto($origen, 'lastname'),
            'birth_date' => $this->fecha($this->texto($origen, 'birthday')),
            'year' => $anio,
            'type' => $tipo->value,
            'career' => $this->texto($origen, 'career'),
            'career_year' => $this->texto($origen, 'career_year', 50),
            'institution' => $this->texto($origen, 'establishment'),
            'establishment_city' => $this->texto($origen, 'establishment_city'),
            'ticket_price' => $tipo === ScholarshipType::Transporte ? $this->texto($origen, 'ticket_price', 100) : null,
            'backup' => $respaldo === [] ? null : json_encode($respaldo, JSON_UNESCAPED_UNICODE),
            'created_at' => $ahora,
            'updated_at' => $ahora,
            // Solo para elegir entre repetidas: no es una columna de la tabla (se saca al guardar).
            'modificada' => (string) ($origen->updated_at ?? ''),
        ];
    }

    /**
     * Lo que declaró cada año sobre trabajo e ingresos, y vivienda. Es un respaldo: no se muestra en pantalla.
     * Sin domicilios ni teléfonos. Las claves van en castellano porque las va a leer una persona.
     *
     * @return array<string, array<string, string>>
     */
    private function respaldoDeLaFila(object $origen): array
    {
        $respaldo = [
            'alumno' => [
                'ocupacion' => $this->texto($origen, 'occupation'),
                'ingreso' => $this->texto($origen, 'income'),
                'vivienda' => $this->texto($origen, 'living_place'),
                'tiene_auto' => $this->texto($origen, 'owns_car'),
            ],
            'madre' => [
                'apellido' => $this->texto($origen, 'mother_lastname'),
                'nombre' => $this->texto($origen, 'mother_name'),
                'dni' => $this->texto($origen, 'mother_document_number'),
                'ocupacion' => $this->texto($origen, 'mother_occupation'),
                'ingreso' => $this->texto($origen, 'mother_income'),
            ],
            'padre' => [
                'apellido' => $this->texto($origen, 'father_lastname'),
                'nombre' => $this->texto($origen, 'father_name'),
                'dni' => $this->texto($origen, 'father_document_number'),
                'ocupacion' => $this->texto($origen, 'father_occupation'),
                'ingreso' => $this->texto($origen, 'father_income'),
            ],
        ];

        // Se sacan los datos vacíos y las personas sin ningún dato.
        $respaldo = array_map(fn (array $datos) => array_filter($datos, fn ($valor) => $valor !== null), $respaldo);

        return array_filter($respaldo, fn (array $datos) => $datos !== []);
    }

    /**
     * El valor de una columna como texto sin espacios de más, o null si no existe o está vacío. El sitio viejo tiene
     * columnas distintas en cada tabla (Transporte no tiene madre ni padre, por ejemplo), por eso se lee con cuidado.
     */
    private function texto(object $origen, string $columna, int $largoMaximo = 255): ?string
    {
        $valor = $origen->{$columna} ?? null;

        if ($valor === null) {
            return null;
        }

        $valor = trim((string) $valor);

        return $valor === '' ? null : mb_substr($valor, 0, $largoMaximo);
    }

    /**
     * La fecha como `Y-m-d`, o null si viene vacía o inválida (el sitio viejo tiene algunas "0000-00-00").
     */
    private function fecha(?string $texto): ?string
    {
        if ($texto === null) {
            return null;
        }

        try {
            $fecha = Carbon::parse($texto);
        } catch (\Throwable) {
            return null;
        }

        return $fecha->year >= 1900 ? $fecha->toDateString() : null;
    }

    /**
     * Guarda las filas de a tandas. Si ya existía (mismo DNI, año y beca) la actualiza.
     *
     * @param  list<array<string, mixed>>  $filas
     */
    private function guardar(array $filas): void
    {
        $filas = array_map(function (array $fila) {
            unset($fila['modificada']);

            return $fila;
        }, $filas);

        foreach (array_chunk($filas, self::FILAS_POR_TANDA_AL_GUARDAR) as $tanda) {
            ScholarshipHistory::upsert(
                $tanda,
                ['document_number', 'year', 'type'],
                ['cuil', 'first_name', 'last_name', 'birth_date', 'career', 'career_year', 'institution', 'establishment_city', 'ticket_price', 'backup', 'updated_at'],
            );
        }
    }
}
