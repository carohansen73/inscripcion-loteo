<?php

namespace Database\Seeders;

use App\Enums\DocumentAppliesTo;
use App\Enums\DocumentStage;
use App\Enums\DocumentSubject;
use App\Enums\FormStep;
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
                'step' => $options['step'] ?? null,
                'is_required' => $options['required'] ?? true,
                'applies_to' => $options['applies_to'] ?? DocumentAppliesTo::Siempre,
                'help_text' => $options['help'] ?? null,
                'sort' => ++$sort,
            ]);
        }
    }

    /**
     * Cada fila: [beca, documento, a quién, opciones]. En las opciones, `step` es el paso del formulario
     * donde se pide (sin `step`, no se pide en el formulario: es el seguimiento de mitad de año).
     *
     * @return list<array{0: string, 1: string, 2: DocumentSubject, 3?: array<string, mixed>}>
     */
    private function requirements(): array
    {
        $optional = ['required' => false];
        $followUp = ['stage' => DocumentStage::Seguimiento];
        $renewal = ['applies_to' => DocumentAppliesTo::Renovacion];

        $rows = [];

        // Beca de Estudio: los documentos del alumno se reparten entre sus pasos.
        $studentSteps = [
            'dni_front' => FormStep::Identidad,
            'dni_back' => FormStep::Identidad,
            'enrollment_certificate' => FormStep::Estudios,
            'academic_record' => FormStep::Estudios,
            'study_plan' => FormStep::Estudios,
            'income_proof' => FormStep::Extra,
        ];
        foreach ($studentSteps as $type => $step) {
            $rows[] = ['study', $type, DocumentSubject::Alumno, ['step' => $step]];
        }
        $rows[] = ['study', 'approved_subjects', DocumentSubject::Alumno, [...$renewal, 'step' => FormStep::Estudios]];
        $rows[] = ['study', 'current_subjects', DocumentSubject::Alumno, [...$renewal, 'step' => FormStep::Estudios]];
        $rows[] = ['study', 'other', DocumentSubject::Alumno, [...$optional, 'step' => FormStep::Extra]];

        // Obligatorio para cada hijo cargado (el código solo lo pide a los hijos que el alumno cargó).
        foreach (['dni_front', 'dni_back'] as $type) {
            $rows[] = ['study', $type, DocumentSubject::Hijo, ['step' => FormStep::Identidad]];
        }

        // Madre y padre: cada uno tiene todo en su propio paso.
        $parentSteps = [
            [DocumentSubject::Madre, FormStep::Madre],
            [DocumentSubject::Padre, FormStep::Padre],
        ];
        foreach ($parentSteps as [$parent, $step]) {
            foreach (['dni_front', 'dni_back', 'income_proof', 'absent_parent_proof'] as $type) {
                $rows[] = ['study', $type, $parent, ['step' => $step]];
            }
        }

        // Seguimiento de mitad de año (solo Estudio): no es un paso del formulario de inscripción.
        foreach (['academic_record', 'approved_subjects', 'current_subjects', 'enrollment_certificate'] as $type) {
            $rows[] = ['study', $type, DocumentSubject::Alumno, $followUp];
        }

        // Beca de Transporte: no tiene paso "extra", así que "otros" va con los estudios.
        $transportSteps = [
            'dni_front' => FormStep::Identidad,
            'dni_back' => FormStep::Identidad,
            'enrollment_certificate' => FormStep::Estudios,
        ];
        foreach ($transportSteps as $type => $step) {
            $rows[] = ['transport', $type, DocumentSubject::Alumno, ['step' => $step]];
        }
        $rows[] = ['transport', 'other', DocumentSubject::Alumno, [...$optional, 'step' => FormStep::Estudios]];

        // El alumno menor carga a UNA persona, que puede ser su madre, su padre u otro responsable:
        // sea cual sea, se la carga en el paso "responsable".
        foreach ([DocumentSubject::Madre, DocumentSubject::Padre, DocumentSubject::Responsable] as $guardian) {
            foreach (['dni_front', 'dni_back'] as $type) {
                $rows[] = ['transport', $type, $guardian, ['step' => FormStep::Responsable]];
            }
        }

        return $rows;
    }
}
