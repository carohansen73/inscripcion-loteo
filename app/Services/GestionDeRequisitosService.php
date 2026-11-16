<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\DocumentAppliesTo;
use App\Enums\DocumentStage;
use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use App\Enums\ScholarshipType;
use App\Exceptions\RequirementChangeNotAllowedException;
use App\Models\DocumentRequirement;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Qué documentos se piden a cada beca, a quién y en qué paso del formulario, desde el panel: ver, agregar, editar y
 * eliminar requisitos. La pantalla pide el permiso `gestionar_requisitos`, que el superadmin da por usuario.
 *
 * Cómo se usa lo que se cambia: `DocumentosService` arma el checklist de cada alumno leyendo esta tabla cada vez; no
 * hay nada que "publicar". Lo que se cambie vale para los borradores y para las inscripciones nuevas (lo ya enviado no
 * se vuelve a revisar).
 *
 * Reglas:
 *  - Al agregar, solo se ofrecen las combinaciones de beca, persona y paso que el formulario realmente tiene
 *    (`ScholarshipType::lugaresParaDocumentos`): si no, el requisito nunca se mostraría.
 *  - Al editar se cambia si es obligatorio, cuándo se pide, el texto de ayuda y el orden. A quién y en qué paso no: para
 *    moverlo, se elimina y se agrega de nuevo.
 *  - No se elimina el comprobante de ausencia de madre o padre (`absent_parent_proof`): el código lo pide solo cuando uno
 *    de los dos no está, y sin el requisito un progenitor ausente no pediría nada. Si no se quiere exigir, se lo marca
 *    como no obligatorio.
 *  - No se repite el mismo documento para la misma persona en la misma beca y etapa.
 *
 * Cada alta, cambio y baja queda en la auditoría (`AuditoriaService`).
 *
 * Dónde tocar: qué combinaciones se ofrecen, en `ScholarshipType::lugaresParaDocumentos`; cómo se ordena la lista, en
 * `listar()`; las reglas, en `eliminar()` y en `SaveRequirementRequest`.
 */
class GestionDeRequisitosService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Los requisitos de una beca, en el orden del formulario: primero los de la inscripción, paso por paso, y al final los
     * del seguimiento de mitad de año (que todavía no se piden en el formulario).
     *
     * @return Collection<int, DocumentRequirement>
     */
    public function listar(ScholarshipType $beca): Collection
    {
        $ordenDePasos = array_flip(array_map(fn (FormStep $paso) => $paso->value, FormStep::cases()));

        return DocumentRequirement::query()
            ->with('documentType')
            ->whereHas('scholarship', fn ($consulta) => $consulta->where('code', $beca->value))
            ->get()
            ->sortBy([
                fn (DocumentRequirement $a, DocumentRequirement $b) => ($a->stage === DocumentStage::Seguimiento) <=> ($b->stage === DocumentStage::Seguimiento),
                fn (DocumentRequirement $a, DocumentRequirement $b) => ($ordenDePasos[$a->step?->value] ?? 99) <=> ($ordenDePasos[$b->step?->value] ?? 99),
                fn (DocumentRequirement $a, DocumentRequirement $b) => $a->sort <=> $b->sort,
            ])
            ->values();
    }

    /**
     * Agrega un requisito de la inscripción. Sin orden, va al final.
     *
     * @param  array{beca: ScholarshipType, sujeto: DocumentSubject, paso: FormStep, document_type_id: int|string, is_required?: mixed, applies_to?: ?string, help_text?: ?string, sort?: ?int}  $datos
     */
    public function crear(User $actor, array $datos): DocumentRequirement
    {
        return DB::transaction(function () use ($actor, $datos) {
            $requisito = DocumentRequirement::create([
                'scholarship_id' => Scholarship::where('code', $datos['beca']->value)->firstOrFail()->id,
                'document_type_id' => (int) $datos['document_type_id'],
                'subject' => $datos['sujeto'],
                'stage' => DocumentStage::Inscripcion,
                'step' => $datos['paso'],
                'is_required' => (bool) ($datos['is_required'] ?? true),
                'applies_to' => $datos['applies_to'] ?? DocumentAppliesTo::Siempre->value,
                'help_text' => $this->textoOVacio($datos['help_text'] ?? null),
                'sort' => $datos['sort'] ?? ((int) DocumentRequirement::max('sort') + 1),
            ]);

            $this->auditoria->registrar(AuditEvent::RequisitoCreado, $actor, $requisito, [
                'descripcion' => $this->descripcion($requisito),
                'despues' => $this->estadoDe($requisito),
            ]);

            return $requisito;
        });
    }

    /**
     * Cambia si es obligatorio, cuándo se pide, la ayuda y el orden. Si algo cambió, queda asentado.
     *
     * @param  array{is_required?: mixed, applies_to?: ?string, help_text?: ?string, sort?: ?int}  $datos
     */
    public function actualizar(User $actor, DocumentRequirement $requisito, array $datos): DocumentRequirement
    {
        return DB::transaction(function () use ($actor, $requisito, $datos) {
            $antes = $this->estadoDe($requisito);

            $requisito->update([
                'is_required' => (bool) ($datos['is_required'] ?? false),
                'applies_to' => $datos['applies_to'] ?? $requisito->applies_to->value,
                'help_text' => $this->textoOVacio($datos['help_text'] ?? null),
                'sort' => $datos['sort'] ?? $requisito->sort,
            ]);

            $despues = $this->estadoDe($requisito->refresh());

            if ($antes !== $despues) {
                $this->auditoria->registrar(AuditEvent::RequisitoModificado, $actor, $requisito, [
                    'descripcion' => $this->descripcion($requisito),
                    'antes' => $antes,
                    'despues' => $despues,
                ]);
            }

            return $requisito;
        });
    }

    /**
     * Elimina un requisito (deja de pedirse; los documentos ya subidos quedan donde están).
     *
     * @throws RequirementChangeNotAllowedException
     */
    public function eliminar(User $actor, DocumentRequirement $requisito): void
    {
        $requisito->loadMissing('documentType');

        if ($requisito->documentType->code === DocumentosService::COMPROBANTE_DE_AUSENCIA) {
            throw new RequirementChangeNotAllowedException(
                'Este requisito no se elimina: el sistema pide el comprobante de ausencia solo cuando la madre o el padre no está. Si no querés exigirlo, editalo y marcalo como no obligatorio.'
            );
        }

        DB::transaction(function () use ($actor, $requisito) {
            $descripcion = $this->descripcion($requisito);
            $requisito->delete();

            $this->auditoria->registrar(AuditEvent::RequisitoEliminado, $actor, null, ['descripcion' => $descripcion]);
        });
    }

    /**
     * "Constancia de alumno regular · Alumno · paso Estudios · Beca de Estudio": para la lista y para la auditoría.
     */
    public function descripcion(DocumentRequirement $requisito): string
    {
        $requisito->loadMissing(['documentType', 'scholarship']);

        $beca = ScholarshipType::tryFrom($requisito->scholarship->code)?->label() ?? $requisito->scholarship->name;
        $donde = $requisito->step === null ? 'seguimiento de mitad de año' : 'paso '.$requisito->step->label();

        return "{$requisito->documentType->name} · {$requisito->subject->label()} · {$donde} · {$beca}";
    }

    /**
     * ¿Ya se pide ese documento a esa persona en esa beca y etapa? (La base no permite repetirlo.)
     */
    public function yaExiste(ScholarshipType $beca, int $documentTypeId, DocumentSubject $sujeto): bool
    {
        return DocumentRequirement::query()
            ->where('document_type_id', $documentTypeId)
            ->where('subject', $sujeto->value)
            ->where('stage', DocumentStage::Inscripcion->value)
            ->whereHas('scholarship', fn ($consulta) => $consulta->where('code', $beca->value))
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function estadoDe(DocumentRequirement $requisito): array
    {
        return [
            'is_required' => (bool) $requisito->is_required,
            'applies_to' => $requisito->applies_to->value,
            'help_text' => $requisito->help_text,
            'sort' => (int) $requisito->sort,
        ];
    }

    private function textoOVacio(?string $texto): ?string
    {
        $texto = trim((string) $texto);

        return $texto === '' ? null : $texto;
    }
}
