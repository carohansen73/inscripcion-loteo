<?php

namespace Database\Seeders;

use App\Models\TipoDocumento;
use Illuminate\Database\Seeder;

class TipoDocumentoSeeder extends Seeder
{
    /**
     * Los documentos del punto 5 del pliego. Idempotente: no pisa lo que ya esté cargado.
     * Qué se pide y a quién se define en el código de la inscripción, no acá.
     */
    public function run(): void
    {
        $tipos = [
            ['dni_frente', 'DNI (frente)', 'jpg,png,pdf', null],
            ['dni_dorso', 'DNI (dorso)', 'jpg,png,pdf', null],
            ['residencia', 'Constancia de residencia', 'jpg,png,pdf', 'DNI actualizado o dos comprobantes de domicilio en el distrito.'],
            ['alumno_regular', 'Constancia de alumno regular', 'pdf', null],
            ['ddjj_excepcion', 'Declaración jurada de excepción de inscripción', 'pdf', 'Para un menor que forma parte de más de un grupo familiar.'],
            ['ddjj_inmuebles', 'Declaración jurada de bienes inmuebles', 'pdf', null],
            ['ddjj_planes_vivienda', 'Declaración jurada de no ser beneficiario de planes de vivienda', 'pdf', null],
            ['ddjj_ingresos', 'Declaración jurada de ingresos', 'pdf', null],
            ['certificacion_ingresos', 'Certificación de ingresos', 'pdf', 'Recibos de los últimos tres meses o certificación contable.'],
            ['planilla_testigos', 'Planilla de testigos de ingresos', 'pdf', 'Para trabajadores informales: dos testigos que no sean del grupo familiar.'],
            ['ddjj_garante', 'Declaración jurada de garante', 'pdf', null],
            ['ddjj_domicilio', 'Declaración jurada de constitución de domicilio', 'pdf', null],
            ['ddjj_construccion', 'Declaración jurada de compromiso de construcción', 'pdf', null],
            ['ddjj_forma_de_pago', 'Declaración jurada de aceptación de forma de pago', 'pdf', null],
        ];

        foreach ($tipos as [$codigo, $nombre, $formatos, $descripcion]) {
            TipoDocumento::firstOrCreate(
                ['codigo' => $codigo],
                ['nombre' => $nombre, 'formatos' => $formatos, 'descripcion' => $descripcion],
            );
        }
    }
}
