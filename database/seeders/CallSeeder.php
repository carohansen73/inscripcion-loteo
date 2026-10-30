<?php

namespace Database\Seeders;

use App\Models\Call;
use Illuminate\Database\Seeder;

/**
 * Convocatoria 2026. Abre el 1/12/2026 y cierra el 15/03/2027; el seguimiento es del 1 al 30/07/2027. Después las cambia el superadmin desde el panel.
 *
 * Idempotente y sin pisar cambios: si la convocatoria ya existe no se toca, para no volver a las
 * fechas de acá después de que el superadmin las haya modificado.
 */
class CallSeeder extends Seeder
{
    public function run(): void
    {
        $call = Call::firstOrCreate(['year' => 2026], [
            'name' => 'Becas Municipales 2026',
            'opens_at' => '2026-12-01 00:00:00',
            'closes_at' => '2027-03-15 23:59:59',
        ]);

        // Seguimiento de mitad de año: se completa solo si falta, sin pisar lo que se haya cargado.
        $call->follow_up_opens_at ??= '2027-07-01 00:00:00';
        $call->follow_up_closes_at ??= '2027-07-30 23:59:59';
        $call->save();
    }
}
