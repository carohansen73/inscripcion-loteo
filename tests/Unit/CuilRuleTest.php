<?php

namespace Tests\Unit;

use App\Rules\Cuil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CuilRuleTest extends TestCase
{
    private function passes(string $cuil, ?string $document = null): bool
    {
        $failed = false;

        (new Cuil($document))->validate('cuil', $cuil, function () use (&$failed) {
            $failed = true;
        });

        return ! $failed;
    }

    public function test_acepta_un_cuil_valido(): void
    {
        $this->assertTrue($this->passes('20123456786'));
    }

    public function test_acepta_cuil_de_empresa_y_prefijo_23(): void
    {
        $this->assertTrue($this->passes(Cuil::generate('12345678', '30')));
        $this->assertTrue($this->passes(Cuil::generate('12345678', '23')));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCuils(): array
    {
        return [
            'dígito verificador mal' => ['20123456787'],
            'prefijo inexistente' => ['10123456786'],
            'muy corto' => ['2012345678'],
            'muy largo' => ['201234567866'],
            'con guiones (se normaliza antes)' => ['20-12345678-6'],
            'letras' => ['2012345678a'],
            'vacío' => [''],
        ];
    }

    #[DataProvider('invalidCuils')]
    public function test_rechaza_un_cuil_invalido(string $cuil): void
    {
        $this->assertFalse($this->passes($cuil));
    }

    public function test_debe_coincidir_con_el_dni(): void
    {
        $this->assertTrue($this->passes('20123456786', '12345678'));
        $this->assertFalse($this->passes('20123456786', '12345679'));
    }

    public function test_un_dni_de_siete_digitos_se_completa_con_cero(): void
    {
        $cuil = Cuil::generate('1234567');

        $this->assertSame('01234567', substr($cuil, 2, 8));
        $this->assertTrue($this->passes($cuil, '1234567'));
    }

    public function test_generate_siempre_arma_un_cuil_valido(): void
    {
        foreach (range(1, 2000) as $i) {
            $document = (string) random_int(1000000, 99999999);

            $this->assertTrue($this->passes(Cuil::generate($document), $document), "DNI $document");
        }
    }
}
