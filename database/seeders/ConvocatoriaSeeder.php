<?php

namespace Database\Seeders;

use App\Models\Convocatoria;
use Illuminate\Database\Seeder;

class ConvocatoriaSeeder extends Seeder
{
    /**
     * Crea la convocatoria si todavía no hay ninguna. Las fechas son provisorias: el municipio no las definió
     * (ver docs/PLAN.md, consulta 9). Se cambian acá o desde la base antes de publicar.
     */
    public function run(): void
    {
        if (Convocatoria::exists()) {
            return;
        }

        Convocatoria::create([
            'nombre' => 'Mi Lote – Mi Casa',
            'apertura' => '2027-01-18 08:00:00',
            'cierre' => '2027-02-18 13:00:00',
        ]);
    }
}
