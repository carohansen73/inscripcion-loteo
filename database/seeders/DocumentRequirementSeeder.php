<?php

namespace Database\Seeders;

use App\Enums\DocumentAppliesTo;
use App\Enums\DocumentStage;
use App\Enums\DocumentSubject;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Models\Scholarship;
use Illuminate\Database\Seeder;

/**
 * Qué documento se pide, a quién y cuándo. Corre después de
 * ScholarshipSeeder y DocumentTypeSeeder.
 *
 * Los requisitos de madre, padre y responsable se cargan completos: el código solo los pide a
 * quien el alumno efectivamente cargó (y, si falta madre o padre, pide el acta en su lugar).
 *
 * Idempotente y sin pisar cambios: si el requisito ya existe no se toca.
 */
class DocumentRequirementSeeder extends Seeder
{
    public function run(): void
    {
        $scholarships = Scholarship::pluck('id', 'code');
        $types = DocumentType::pluck('id', 'code');

        $sort = 0;

        foreach ($this->requirements() as $requirement) {
            [$scholarship, $type, $subject] = $requirement;
            $options = $requirement[3] ?? [];

            DocumentRequirement::firstOrCreate([
                'scholarship_id' => $scholarships[$scholarship],
                'document_type_id' => $types[$type],
                'subject' => $subject,
                'stage' => $options['stage'] ?? DocumentStage::Inscripcion,
            ], [
                'is_required' => $options['required'] ?? true,
                'applies_to' => $options['applies_to'] ?? DocumentAppliesTo::Siempre,
                'help_text' => $options['help'] ?? null,
                'sort' => ++$sort,
            ]);
        }
    }

    /**
     * @return list<array{0: string, 1: string, 2: DocumentSubject, 3?: array<string, mixed>}>
     */
    private function requirements(): array
    {
        $optional = ['required' => false];
        $followUp = ['stage' => DocumentStage::Seguimiento];
        $renewal = ['applies_to' => DocumentAppliesTo::Renovacion];
        $parents = [DocumentSubject::Madre, DocumentSubject::Padre];
        $parentsAndGuardian = [...$parents, DocumentSubject::Responsable];

        $rows = [];

        // Beca de Estudio
        foreach (['dni_front', 'dni_back', 'enrollment_certificate', 'academic_record', 'study_plan', 'income_proof'] as $type) {
            $rows[] = ['study', $type, DocumentSubject::Alumno];
        }
        $rows[] = ['study', 'approved_subjects', DocumentSubject::Alumno, $renewal];
        $rows[] = ['study', 'current_subjects', DocumentSubject::Alumno, $renewal];
        $rows[] = ['study', 'other', DocumentSubject::Alumno, $optional];
        foreach (['dni_front', 'dni_back'] as $type) {
            // Obligatorio para cada hijo cargado (el código solo lo pide a los hijos que el alumno cargó).
            $rows[] = ['study', $type, DocumentSubject::Hijo];
        }
        foreach ($parents as $parent) {
            foreach (['dni_front', 'dni_back', 'income_proof', 'absent_parent_proof'] as $type) {
                $rows[] = ['study', $type, $parent];
            }
        }

        // Seguimiento de mitad de año (solo Estudio)
        foreach (['academic_record', 'approved_subjects', 'current_subjects', 'enrollment_certificate'] as $type) {
            $rows[] = ['study', $type, DocumentSubject::Alumno, $followUp];
        }

        // Beca de Transporte
        foreach (['dni_front', 'dni_back', 'enrollment_certificate'] as $type) {
            $rows[] = ['transport', $type, DocumentSubject::Alumno];
        }
        $rows[] = ['transport', 'other', DocumentSubject::Alumno, $optional];
        foreach ($parentsAndGuardian as $guardian) {
            foreach (['dni_front', 'dni_back'] as $type) {
                $rows[] = ['transport', $type, $guardian];
            }
        }

        return $rows;
    }
}
