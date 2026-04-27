<?php

namespace Database\Seeders;

use App\Models\RequiredFile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RequiredFileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        RequiredFile::insert([


        // TODO
        // VER LO DE SEGUIMOENTO, UE HAY Q PONER EN ESTUDIO, QUE EN TARTNSPORTE.

        // ASI ME SIRVE PARA ESTUDIO Y TRANSPORTE EL MISO ARCHIVO O DEBO SUBIR UNO PARA CADA INSCRIPCION,
        // DUPLICANDO ASI ARCHIVOS?

            // ------------- BECA ESTUDIO (id 1) -------------

            // Paso 2
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 1, // student_certificate
                'step'            => 2,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 2, // secondary_transcript (analitico)
                'step'            => 2,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 3, // study_plan
                'step'            => 2,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 4, // other_files
                'step'            => 2,
                'is_required'     => false,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],

            // Paso 3 - Madre // o certificado ausencia o haberes
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 7, // (ingresos o negativa)
                'step'            => 3,
                'is_required'     => true,
                'exclusive_group' => 'mother_docs', // o certificado ausencia o haberes
                'period'          => 'inicial',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 8, // ausencia
                'step'            => 3,
                'is_required'     => true,
                'exclusive_group' => 'mother_docs', // o certificado ausencia o haberes
                'period'          => 'inicial',
            ],

            // Paso 4 - Padre // o certificado ausencia o haberes
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 9, // (ingresos o negativa)
                'step'            => 4,
                'is_required'     => true,
                'exclusive_group' => 'father_docs', // certificado ausencia o haberes
                'period'          => 'inicial',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 10, // ausencia
                'step'            => 4,
                'is_required'     => true,
                'exclusive_group' => 'father_docs', // o certificado ausencia o haberes excluyente
                'period'          => 'inicial',
            ],

            // Paso 5
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 11, // ingresos o negativa anses del estudiante
                'step'            => 5,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],

            // Seguimiento mitad de año - Estudio
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 1, // student_certificate (alumno regular)
                'step'            => null,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'seguimiento',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 2, // secondary_transcript (analítico con materias)
                'step'            => null,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'seguimiento',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 12, // Materias aprobadas
                'step'            => null,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'seguimiento',
            ],
            [
                'scholarship_id'  => 1,
                'file_type_id'    => 13, // Materias cursandose
                'step'            => null,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'seguimiento',
            ],


            // ------------- BECA TRANSPORTE (id 2) -------------

            // Paso 2
            [
                'scholarship_id'  => 2,
                'file_type_id'    => 1, // student_certificate
                'step'            => 2,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],
            [
                'scholarship_id'  => 2,
                'file_type_id'    => 4, // other_files
                'step'            => 2,
                'is_required'     => false,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],

            // Paso 3 - Responsable de cobro
            [
                'scholarship_id'  => 2,
                'file_type_id'    => 5, // responsible_dni_front
                'step'            => 3,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],
            [
                'scholarship_id'  => 2,
                'file_type_id'    => 6, // responsible_dni_back
                'step'            => 3,
                'is_required'     => true,
                'exclusive_group' => null,
                'period'          => 'inicial',
            ],

        ]);
    }
}
