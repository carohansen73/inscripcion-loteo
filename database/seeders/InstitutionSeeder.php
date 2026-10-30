<?php

namespace Database\Seeders;

use App\Models\Institution;
use Illuminate\Database\Seeder;

/**
 * Listado inicial de instituciones. "Otra" no es una fila: el alumno escribe el nombre y se agrega
 * al listado al momento (ver docs/BACKLOG.md, sprint 3).
 *
 * Idempotente y sin pisar cambios: si la institución ya existe no se toca, para no deshacer lo que
 * se haya editado después desde el panel (orden, activa o no).
 */
class InstitutionSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            // Tres Arroyos
            'I.S.F.D. y T. N°33',
            'I.S.F.D. N°167',
            'CRESta',
            'Siglo 21 (a distancia)',
            'UCASAL (a distancia)',
            'FASTA (a distancia)',
            'C.F.L. N°401 (Convenio CGT)',
            'Conservatorio de Música',
            // Afuera de la ciudad
            'Universidad Nacional del Sur (U.N.S.)',
            'Universidad Nacional de Mar del Plata (U.N.M.D.P.)',
            'Universidad de Buenos Aires (U.B.A.)',
            'Universidad Nacional de La Plata (U.N.L.P.)',
            'Universidad Nacional del Centro (U.N.I.C.E.N.)',
        ];

        foreach ($names as $index => $name) {
            Institution::firstOrCreate(['name' => $name], ['sort' => $index + 1]);
        }
    }
}
