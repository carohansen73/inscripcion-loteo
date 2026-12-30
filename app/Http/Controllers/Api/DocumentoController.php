<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoDocumento;
use App\Http\Controllers\Api\Concerns\UsaInscripcionEnCurso;
use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentoRequest;
use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Services\ArchivoSeguroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * API de los archivos de la inscripción en curso. Nunca recibe el id de una persona ni de una inscripción:
 * las saca de la sesión, así nadie puede tocar archivos de otro.
 */
class DocumentoController extends Controller
{
    use UsaInscripcionEnCurso;

    /** GET /api/inscripcion/documentos · Lista vacía si todavía no hay inscripción. */
    public function index(Request $request): JsonResponse
    {
        $inscripcion = $request->user()->persona?->inscripciones()
            ->where('convocatoria_id', Convocatoria::vigente()?->id)
            ->first();

        if (! $inscripcion) {
            return response()->json(['data' => []]);
        }

        $integrantes = $inscripcion->integrantes()->pluck('persona_id')->all();

        $documentos = $inscripcion->documentos()->with('tipo', 'persona')->orderBy('id')->get()
            ->map(fn (Documento $documento) => $this->paraFormulario($documento, $inscripcion, $integrantes))
            ->filter(fn (array $documento) => $documento['de'] !== null)
            ->values();

        return response()->json(['data' => $documentos]);
    }

    /**
     * POST /api/inscripcion/documentos (multipart: de, dni, tipo, archivo)
     *
     * Errores: 401 sin sesión · 409 sin datos, cerrada o ya enviada · 422 archivo o datos inválidos · 429 muchos pedidos.
     */
    public function store(DocumentoRequest $request, ArchivoSeguroService $archivos): JsonResponse
    {
        $inscripcion = $this->inscripcion($request);
        $this->controlarQueSePuedaEditar($inscripcion);

        $de = $request->validated('de');
        $persona = $this->persona($inscripcion, $de, $request->validated('dni'));
        $tipo = TipoDocumento::where('codigo', $request->validated('tipo'))->firstOrFail();
        if (! $persona->admiteDocumento($tipo->codigo, $inscripcion)) {
            throw ValidationException::withMessages(['archivo' => 'Ese documento no corresponde para esta persona.']);
        }

        $maximo = config("loteo.documentos.por_persona.$de.{$tipo->codigo}");
        $archivo = $request->file('archivo');

        $documento = DB::transaction(function () use ($request, $inscripcion, $persona, $tipo, $maximo, $archivo, $archivos) {
            // Bloquea la inscripción para que dos subidas a la vez no pasen el tope.
            Inscripcion::whereKey($inscripcion->id)->lockForUpdate()->first();

            $cargados = $inscripcion->documentos()->where('persona_id', $persona->id)->where('tipo_documento_id', $tipo->id)->count();

            if ($cargados >= $maximo) {
                throw ValidationException::withMessages(['archivo' => 'Ya cargaste este documento. Quitá el anterior para subir otro.']);
            }

            $guardado = $archivos->guardar($archivo, $tipo, subcarpeta: ArchivoSeguroService::carpetaDe($inscripcion));

            return $inscripcion->documentos()->create($guardado + [
                'tipo_documento_id' => $tipo->id,
                'persona_id' => $persona->id,
                'nombre_original' => $this->nombreLimpio($archivo->getClientOriginalName()),
                'estado' => EstadoDocumento::Pendiente,
                'subido_por' => $request->user()->id,
            ]);
        });

        $documento->setRelation('tipo', $tipo)->setRelation('persona', $persona);
        $integrantes = $inscripcion->integrantes()->pluck('persona_id')->all();

        return response()->json(['data' => $this->paraFormulario($documento, $inscripcion, $integrantes)], 201);
    }

    /**
     * DELETE /api/inscripcion/documentos/{id}
     * Si la oficina ya lo revisó, se conserva como historial; si no, se borra con su archivo.
     *
     * Errores: 404 no es tuyo · 409 cerrada, ya enviada o documento aprobado.
     */
    public function destroy(Request $request, int $documento): JsonResponse
    {
        $inscripcion = $this->inscripcion($request);
        $this->controlarQueSePuedaEditar($inscripcion);

        $documento = $inscripcion->documentos()->findOrFail($documento);

        abort_if($documento->estado === EstadoDocumento::Aprobado, 409, 'Este documento ya fue aprobado y no se puede quitar.');

        if ($documento->estado === EstadoDocumento::Pendiente) {
            Storage::disk($documento->disco)->delete($documento->ruta);
            $documento->forceDelete();
        } else {
            $documento->delete();
        }

        return response()->json(null, 204);
    }

    /** La persona de ESTA inscripción a la que pertenece el archivo. */
    private function persona(Inscripcion $inscripcion, string $de, ?string $dni): Persona
    {
        $persona = match ($de) {
            'solicitante' => $inscripcion->solicitante,
            'garante' => $inscripcion->garante,
            'integrante' => $inscripcion->integrantes()->whereRelation('persona', 'dni', $dni)->first()?->persona,
        };

        if (! $persona) {
            throw ValidationException::withMessages(['archivo' => 'Primero guardá los datos de esta persona.']);
        }

        return $persona;
    }

    private function paraFormulario(Documento $documento, Inscripcion $inscripcion, array $integrantes): array
    {
        $de = match (true) {
            $documento->persona_id === $inscripcion->solicitante_id => 'solicitante',
            $documento->persona_id === $inscripcion->garante_id => 'garante',
            in_array($documento->persona_id, $integrantes, true) => 'integrante',
            default => null,
        };

        return [
            'id' => $documento->id,
            'tipo' => $documento->tipo->codigo,
            'de' => $de,
            'dni' => $de === 'integrante' ? $documento->persona->dni : null,
            'nombre' => $documento->nombre_original,
            'tamano_kb' => $documento->tamano_kb,
            'url' => route('documentos.ver', $documento->id),
            'se_puede_quitar' => $documento->estado !== EstadoDocumento::Aprobado,
        ];
    }

    /** El nombre que traía el archivo solo se muestra en pantalla: sin rutas ni caracteres raros. */
    private function nombreLimpio(string $nombre): string
    {
        $limpio = preg_replace('/[^\pL\pN ._()-]/u', '', basename($nombre)) ?? '';

        return Str::limit($limpio, 150, '') ?: 'archivo';
    }
}
