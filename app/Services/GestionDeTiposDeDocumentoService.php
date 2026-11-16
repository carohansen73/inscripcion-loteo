<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\DocumentOwner;
use App\Exceptions\RequirementChangeNotAllowedException;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Los tipos de documento (qué papeles existen), desde el panel: agregar uno nuevo para poder pedirlo, y cambiar su
 * nombre, descripción, formatos y tamaño. Va con el permiso `gestionar_requisitos`, igual que los requisitos (que son
 * los que dicen a quién se le pide cada tipo y en qué paso).
 *
 * Reglas:
 *  - `owner` se elige al agregar y no se cambia después: "persona" se sube una vez y vale para los años siguientes;
 *    "inscripcion" se sube cada año. Cambiarlo con documentos ya subidos los dejaría mal asociados.
 *  - El `code` se arma solo a partir del nombre y no se cambia.
 *  - Se elimina solo si ningún requisito lo pide y nadie subió uno. Los dos que el código usa por nombre
 *    (`absent_parent_proof` y `cbu_image`) no se eliminan nunca.
 *  - Los formatos son PDF, JPG y PNG. El tamaño máximo vale para los PDF; las fotos se achican y tienen su tope en
 *    `config/becas.php`.
 *
 * Cada alta, cambio y baja queda en la auditoría (`AuditoriaService`).
 *
 * Dónde tocar: qué formatos se ofrecen, en `FORMATOS`; los topes de tamaño, en `PDF_MAX_MB`; los tipos protegidos, en
 * `PROTEGIDOS`.
 */
class GestionDeTiposDeDocumentoService
{
    /** Formato que elige quien administra => extensiones que se guardan en `allowed_formats`. */
    public const FORMATOS = [
        'pdf' => ['pdf'],
        'jpg' => ['jpg', 'jpeg'],
        'png' => ['png'],
    ];

    /** Tope que se puede poner al peso de un PDF, en megas. */
    public const PDF_MAX_MB = 20;

    /** Los tipos que el código usa por nombre: no se eliminan. */
    private const PROTEGIDOS = [DocumentosService::COMPROBANTE_DE_AUSENCIA, CuentaDeCobroService::CODIGO_IMAGEN];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Todos los tipos por nombre, con cuántos requisitos los piden y cuántos documentos se subieron de cada uno.
     *
     * @return Collection<int, DocumentType>
     */
    public function listar(): Collection
    {
        return DocumentType::query()
            ->withCount(['requirements', 'documents as documents_count' => fn ($documentos) => $documentos->withTrashed()])
            ->orderBy('name')
            ->get();
    }

    /**
     * Agrega un tipo nuevo.
     *
     * @param  array{name: string, description?: ?string, owner: string, formats: list<string>, max_mb: int|string}  $datos
     */
    public function crear(User $actor, array $datos): DocumentType
    {
        return DB::transaction(function () use ($actor, $datos) {
            $tipo = DocumentType::create([
                'code' => $this->codigoPara($datos['name']),
                'name' => $datos['name'],
                'description' => $this->textoOVacio($datos['description'] ?? null),
                'owner' => DocumentOwner::from($datos['owner']),
                'allowed_formats' => $this->formatosComoTexto($datos['formats']),
                'max_kb' => (int) $datos['max_mb'] * 1024,
            ]);

            $this->auditoria->registrar(AuditEvent::TipoDeDocumentoCreado, $actor, $tipo, ['nombre' => $tipo->name, 'despues' => $this->estadoDe($tipo)]);

            return $tipo;
        });
    }

    /**
     * Cambia nombre, descripción, formatos y tamaño. Si algo cambió, queda asentado.
     *
     * @param  array{name: string, description?: ?string, formats: list<string>, max_mb: int|string}  $datos
     */
    public function actualizar(User $actor, DocumentType $tipo, array $datos): DocumentType
    {
        return DB::transaction(function () use ($actor, $tipo, $datos) {
            $antes = $this->estadoDe($tipo);

            $tipo->update([
                'name' => $datos['name'],
                'description' => $this->textoOVacio($datos['description'] ?? null),
                'allowed_formats' => $this->formatosComoTexto($datos['formats']),
                'max_kb' => (int) $datos['max_mb'] * 1024,
            ]);

            $despues = $this->estadoDe($tipo->refresh());

            if ($antes !== $despues) {
                $this->auditoria->registrar(AuditEvent::TipoDeDocumentoModificado, $actor, $tipo, ['nombre' => $tipo->name, 'antes' => $antes, 'despues' => $despues]);
            }

            return $tipo;
        });
    }

    /**
     * Elimina un tipo que nadie pide ni subió.
     *
     * @throws RequirementChangeNotAllowedException
     */
    public function eliminar(User $actor, DocumentType $tipo): void
    {
        if (in_array($tipo->code, self::PROTEGIDOS, true)) {
            throw new RequirementChangeNotAllowedException("«{$tipo->name}» no se elimina: el sistema lo necesita.");
        }

        $requisitos = $tipo->requirements()->count();

        if ($requisitos > 0) {
            throw new RequirementChangeNotAllowedException("«{$tipo->name}» se pide en {$requisitos} ".($requisitos === 1 ? 'requisito' : 'requisitos').': eliminá esos requisitos primero.');
        }

        $documentos = Document::withTrashed()->where('document_type_id', $tipo->id)->count();

        if ($documentos > 0) {
            throw new RequirementChangeNotAllowedException("Ya se subieron {$documentos} ".($documentos === 1 ? 'documento' : 'documentos')." de «{$tipo->name}»: no se puede eliminar.");
        }

        DB::transaction(function () use ($actor, $tipo) {
            $nombre = $tipo->name;
            $tipo->delete();

            $this->auditoria->registrar(AuditEvent::TipoDeDocumentoEliminado, $actor, null, ['nombre' => $nombre]);
        });
    }

    /**
     * ¿Es uno de los tipos que el código usa por nombre?
     */
    public function esProtegido(DocumentType $tipo): bool
    {
        return in_array($tipo->code, self::PROTEGIDOS, true);
    }

    /**
     * Los formatos de un tipo como los elige la persona en el formulario ("pdf", "jpg", "png").
     *
     * @return list<string>
     */
    public function formatosElegidos(DocumentType $tipo): array
    {
        $guardados = array_map('trim', explode(',', strtolower($tipo->allowed_formats)));

        return array_values(array_filter(
            array_keys(self::FORMATOS),
            fn (string $formato) => array_intersect(self::FORMATOS[$formato], $guardados) !== [],
        ));
    }

    /**
     * Un código único a partir del nombre ("Certificado de discapacidad" => "certificado_de_discapacidad").
     */
    private function codigoPara(string $nombre): string
    {
        $base = Str::limit(Str::slug($nombre, '_'), 40, '') ?: 'documento';
        $codigo = $base;
        $numero = 2;

        while (DocumentType::where('code', $codigo)->exists()) {
            $codigo = $base.'_'.$numero++;
        }

        return $codigo;
    }

    /**
     * @param  list<string>  $formatos  de `FORMATOS`
     */
    private function formatosComoTexto(array $formatos): string
    {
        $extensiones = [];

        foreach (self::FORMATOS as $formato => $lista) {
            if (in_array($formato, $formatos, true)) {
                array_push($extensiones, ...$lista);
            }
        }

        return implode(',', $extensiones);
    }

    /**
     * @return array<string, mixed>
     */
    private function estadoDe(DocumentType $tipo): array
    {
        return [
            'name' => $tipo->name,
            'description' => $tipo->description,
            'allowed_formats' => $tipo->allowed_formats,
            'max_kb' => (int) $tipo->max_kb,
        ];
    }

    private function textoOVacio(?string $texto): ?string
    {
        $texto = trim((string) $texto);

        return $texto === '' ? null : $texto;
    }
}
