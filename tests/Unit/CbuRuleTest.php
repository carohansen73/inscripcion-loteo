<?php

namespace Tests\Unit;

use App\Rules\Cbu;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CbuRuleTest extends TestCase
{
    private function pasa(string $cbu): bool
    {
        $fallo = false;

        (new Cbu)->validate('cbu', $cbu, function () use (&$fallo) {
            $fallo = true;
        });

        return ! $fallo;
    }

    public function test_acepta_un_cbu_valido_del_banco_provincia(): void
    {
        $this->assertTrue($this->pasa(Cbu::generar()));
        $this->assertTrue($this->pasa(Cbu::generar('0140123', '9876543210987')));
    }

    public function test_los_digitos_verificadores_siguen_el_algoritmo_del_bcra(): void
    {
        // CBU de ejemplo muy usado en la documentación del BCRA (de otro banco, por eso se prueba sin el prefijo 014).
        $this->assertTrue(Cbu::esValido('2850590940090418135201'));
        $this->assertFalse(Cbu::esValido('2850590940090418135202'));
        $this->assertFalse(Cbu::esValido('2850590840090418135201'));
    }

    public function test_rechaza_un_cbu_de_otro_banco_aunque_sea_valido(): void
    {
        $this->assertTrue(Cbu::esValido(Cbu::generar('0110000')));
        $this->assertFalse($this->pasa(Cbu::generar('0110000')));
    }

    public function test_rechaza_un_digito_verificador_equivocado(): void
    {
        $cbu = Cbu::generar();
        $ultimo = (int) $cbu[21];

        $this->assertFalse($this->pasa(substr($cbu, 0, 21).(($ultimo + 1) % 10)));
        $this->assertFalse($this->pasa(substr($cbu, 0, 7).((((int) $cbu[7]) + 1) % 10).substr($cbu, 8)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function formatosInvalidos(): array
    {
        return [
            'vacío' => [''],
            'corto' => ['014000012345678901234'],
            'largo' => ['01400001234567890123456'],
            'con letras' => ['0140000A234567890123XY'],
            'con espacios' => ['0140000 1234567890123 4'],
        ];
    }

    #[DataProvider('formatosInvalidos')]
    public function test_rechaza_lo_que_no_son_22_numeros(string $cbu): void
    {
        $this->assertFalse($this->pasa($cbu));
    }
}
