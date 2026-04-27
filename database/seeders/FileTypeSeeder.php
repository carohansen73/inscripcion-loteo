<?php

namespace Database\Seeders;

use App\Models\FileType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FileTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FileType::insert([
            // id 1
            [
                'name'        => 'student_certificate',
                'label'       => 'Constancia de Inscripción / Alumno Regular',
                'description' => 'Constancia de inscripción si es nuevo en la carrera, o constancia de alumno regular si ya cursaba.',
            ],
            // id 2
            // ex analytical
            [
                'name'        => 'secondary_transcript',
                'label'       => 'Analítico del Secundario / Historia Académica',
                'description' => 'Analítico del secundario para nuevos inscriptos, o historia académica para quienes ya cursaban.',
            ],
            // id 3
            [
                'name'        => 'study_plan',
                'label'       => 'Plan de Estudios',
                'description' => 'Plan de estudios de la carrera que cursa el alumno.',
            ],
            // id 4
            [
                'name'        => 'other_files',
                'label'       => 'Otros Archivos',
                'description' => 'Documentación adicional opcional.',
            ],
            // id 5
            [
                'name'        => 'responsible_dni_front',
                'label'       => 'DNI Frente del Responsable de Cobro',
                'description' => 'Frente del DNI del responsable de cobro (obligatorio si el alumno es menor de edad).',
            ],
            // id 6
            [
                'name'        => 'responsible_dni_back',
                'label'       => 'DNI Dorso del Responsable de Cobro',
                'description' => 'Dorso del DNI del responsable de cobro (obligatorio si el alumno es menor de edad).',
            ],
            // id 7
            // ex mother_negative
            [
                'name'        => 'mother_income_certificate',
                'label'       => 'Negativa ANSES / Recibo de Haberes - Madre',
                'description' => 'Negativa de ANSES o recibo de haberes/jubilación de la madre.',
            ],
            // id 8
            // ex not_mother
            [
                'name'        => 'mother_absence_certificate',
                'label'       => 'Declaración Jurada / Acta de Defunción - Madre',
                'description' => 'Declaración jurada de inexistencia de vínculo o acta de defunción de la madre.',
            ],
            // id 9
            // ex father_negative
            [
                'name'        => 'father_income_certificate',
                'label'       => 'Negativa ANSES / Recibo de Haberes - Padre',
                'description' => 'Negativa de ANSES o recibo de haberes/jubilación del padre.',
            ],
            // id 10
            // ex not_father
            [
                'name'        => 'father_absence_certificate',
                'label'       => 'Declaración Jurada / Acta de Defunción - Padre',
                'description' => 'Declaración jurada de inexistencia de vínculo o acta de defunción del padre.',
            ],
            // id 11
            [
                'name'        => 'applicant_income_certificate',
                'label'       => 'Negativa ANSES / Recibo de Haberes - Inscripto',
                'description' => 'Negativa de ANSES o recibo de haberes del propio inscripto.',
            ],
            // Seguimiento academico

            // id 12
            [
                'name'        => 'approved_subjects',
                'label'       => 'Materias aprobadas',
                'description' => 'Documentación que acredite las materias aprobadas hasta el momento.',
            ],

            // id 13
            [
                'name'        => 'in_progress_subjects',
                'label'       => 'Materias cursandose actualmente',
                'description' => 'Documencación que acredite las materias en las que se encuentra inscripto actualmente.',
            ],
        ]);
    }
}
