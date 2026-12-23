<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use LogicException;

/**
 * CUIL/CUIT de 11 dígitos: prefijo válido, dígito verificador correcto y, si se conoce el DNI,
 * que los 8 dígitos del medio sean ese DNI. Se espera el valor ya normalizado (solo dígitos).
 */
class Cuil implements ValidationRule
{
    private const PREFIXES = ['20', '23', '24', '27', '30', '33', '34'];

    private const WEIGHTS = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

    /**
     * @param  string|null  $document  DNI con el que tiene que coincidir (opcional)
     * @param  string  $referencia  cómo se nombra al DNI en el aviso ("tu DNI" para el ciudadano; la administración usa "el DNI nuevo")
     */
    public function __construct(private readonly ?string $document = null, private readonly string $referencia = 'tu DNI') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $cuil = (string) $value;

        if (! preg_match('/^\d{11}$/', $cuil)
            || ! in_array(substr($cuil, 0, 2), self::PREFIXES, true)
            || self::checkDigit(substr($cuil, 0, 10)) !== (int) $cuil[10]) {
            $fail('El CUIL no es válido. Revisá que tenga 11 números y que sean los correctos.');

            return;
        }

        if ($this->document !== null && substr($cuil, 2, 8) !== self::padDocument($this->document)) {
            $fail("El CUIL no coincide con {$this->referencia}.");
        }
    }

    /**
     * CUIL válido (20 o, si el dígito no existe, 23) para un DNI. Sirve para factories y tests.
     */
    public static function generate(string $document, string $prefix = '20'): string
    {
        $base = $prefix.self::padDocument($document);
        $digit = self::checkDigit($base);

        if ($digit !== null) {
            return $base.$digit;
        }

        if ($prefix === '23') {
            throw new LogicException("No existe un CUIL con prefijo 23 para el documento {$document}.");
        }

        return self::generate($document, '23');
    }

    /**
     * Dígito verificador de los primeros 10 dígitos, o null si no existe para ese prefijo
     * (en ese caso el prefijo se cambia a 23).
     */
    public static function checkDigit(string $firstTen): ?int
    {
        $sum = 0;

        foreach (self::WEIGHTS as $position => $weight) {
            $sum += (int) $firstTen[$position] * $weight;
        }

        return match ($remainder = $sum % 11) {
            0 => 0,
            1 => null,
            default => 11 - $remainder,
        };
    }

    private static function padDocument(string $document): string
    {
        return str_pad($document, 8, '0', STR_PAD_LEFT);
    }
}
