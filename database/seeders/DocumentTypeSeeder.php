<?php

namespace Database\Seeders;

use App\Enums\DocumentOwner;
use App\Models\DocumentType;
use Illuminate\Database\Seeder;

/**
 * Qué documentos existen (docs/PROPUESTA-ARQUITECTURA.md §2.4). A quién se le piden y cuándo
 * lo define DocumentRequirementSeeder.
 *
 * El DNI son dos tipos (frente y dorso) porque cada documento guarda un solo archivo.
 * Idempotente y sin pisar cambios: si el tipo ya existe no se toca.
 */
class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            // Se suben una vez y se reutilizan
            ['dni_front', 'DNI (frente)', DocumentOwner::Persona, null, 'jpg,jpeg,png,pdf'],
            ['dni_back', 'DNI (dorso)', DocumentOwner::Persona, null, 'jpg,jpeg,png,pdf'],
            ['study_plan', 'Plan de estudios', DocumentOwner::Persona, null, 'pdf'],
            ['absent_parent_proof', 'Declaración jurada de inexistencia de vínculo o acta de defunción', DocumentOwner::Persona, null, 'pdf,jpg,jpeg,png'],
            // No se pide al inscribirse: se sube con la cuenta de cobro, una vez aprobada la beca (CuentaDeCobroService).
            ['cbu_image', 'Imagen del CBU', DocumentOwner::Persona, 'Captura del home banking o de Cuenta DNI donde se vea el CBU.', 'pdf,jpg,jpeg,png'],

            // Se suben cada año
            ['enrollment_certificate', 'Constancia de inscripción o de alumno regular', DocumentOwner::Inscripcion, null, 'pdf,jpg,jpeg,png'],
            ['academic_record', 'Analítico del secundario o historia académica', DocumentOwner::Inscripcion, null, 'pdf,jpg,jpeg,png'],
            ['income_proof', 'Recibo de sueldo o jubilación, o negativa de ANSES', DocumentOwner::Inscripcion, null, 'pdf,jpg,jpeg,png'],
            ['approved_subjects', 'Materias aprobadas', DocumentOwner::Inscripcion, null, 'pdf,jpg,jpeg,png'],
            ['current_subjects', 'Materias en curso', DocumentOwner::Inscripcion, null, 'pdf,jpg,jpeg,png'],
            ['other', 'Otros documentos', DocumentOwner::Inscripcion, null, 'pdf,jpg,jpeg,png'],
        ];

        foreach ($types as [$code, $name, $owner, $description, $formats]) {
            DocumentType::firstOrCreate(['code' => $code], [
                'name' => $name,
                'owner' => $owner,
                'description' => $description,
                'allowed_formats' => $formats,
            ]);
        }
    }
}
