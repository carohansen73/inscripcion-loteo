<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * CBU de 22 dígitos de una cuenta del Banco Provincia: empieza con el prefijo `014` (config/becas.php →
 * `cuenta.prefijo_cbu`) y tiene bien los dos dígitos verificadores. Se espera el valor ya normalizado
 * (solo dígitos).
 *
 * El CBU son dos bloques, cada uno con su dígito verificador al final:
 *  - bloque 1: banco (3) + sucursal (4) + verificador (1) = 8 dígitos;
 *  - bloque 2: cuenta (13) + verificador (1) = 14 dígitos.
 * El verificador sale de multiplicar cada dígito por un peso fijo, sumar y quedarse con lo que falta para
 * llegar a la decena siguiente.
 */
class Cbu implements ValidationRule
{
    private const PESOS_BLOQUE_1 = [7, 1, 3, 9, 7, 1, 3];

    private const PESOS_BLOQUE_2 = [3, 9, 7, 1, 3, 9, 7, 1, 3, 9, 7, 1, 3];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $cbu = (string) $value;

        if (! preg_match('/^\d{22}$/', $cbu)) {
            $fail('El CBU tiene que tener 22 números.');

            return;
        }

        if (! str_starts_with($cbu, (string) config('becas.cuenta.prefijo_cbu'))) {
            $fail('El CBU tiene que ser de una cuenta del Banco Provincia (empieza con '.config('becas.cuenta.prefijo_cbu').').');

            return;
        }

        if (! self::esValido($cbu)) {
            $fail('El CBU no es válido. Revisá que no tenga un número equivocado.');
        }
    }

    /**
     * ¿Tienen bien los dígitos verificadores los 22 números?
     */
    public static function esValido(string $cbu): bool
    {
        return self::digitoVerificador(substr($cbu, 0, 7), self::PESOS_BLOQUE_1) === (int) $cbu[7]
            && self::digitoVerificador(substr($cbu, 8, 13), self::PESOS_BLOQUE_2) === (int) $cbu[21];
    }

    /**
     * Un CBU válido con ese banco y sucursal (7 dígitos) y ese número de cuenta (13 dígitos). Sirve para
     * factories y tests.
     */
    public static function generar(string $bancoYSucursal = '0140000', string $cuenta = '1234567890123'): string
    {
        return $bancoYSucursal
            .self::digitoVerificador($bancoYSucursal, self::PESOS_BLOQUE_1)
            .$cuenta
            .self::digitoVerificador($cuenta, self::PESOS_BLOQUE_2);
    }

    /**
     * @param  list<int>  $pesos
     */
    private static function digitoVerificador(string $digitos, array $pesos): int
    {
        $suma = 0;

        foreach ($pesos as $posicion => $peso) {
            $suma += (int) $digitos[$posicion] * $peso;
        }

        return (10 - $suma % 10) % 10;
    }
}
