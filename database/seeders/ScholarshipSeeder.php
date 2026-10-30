<?php

namespace Database\Seeders;

use App\Models\Scholarship;
use Illuminate\Database\Seeder;

class ScholarshipSeeder extends Seeder
{
    /**
     * Idempotente: se puede correr todas las veces que haga falta.
     */
    public function run(): void
    {
        $scholarships = [
            ['code' => 'study', 'name' => 'Beca de Estudio', 'sort' => 1],
            ['code' => 'transport', 'name' => 'Beca de Transporte', 'sort' => 2],
        ];

        foreach ($scholarships as $scholarship) {
            Scholarship::updateOrCreate(['code' => $scholarship['code']], $scholarship);
        }
    }
}
