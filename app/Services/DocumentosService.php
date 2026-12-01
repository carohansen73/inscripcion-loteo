<?php

namespace App\Services;

use App\Enums\DocumentAppliesTo;
use App\Enums\DocumentOwner;
use App\Enums\DocumentStage;
use App\Enums\DocumentStatus;
use App\Enums\DocumentSubject;
use App\Enums\FamilySlot;
use App\Enums\FormStep;
use App\Enums\ScholarshipType;
use App\Enums\UserPermission;
use App\Models\Document;
use App\Models\DocumentRequirement;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use App\Models\Scholarship;
use App\Models\User;
use App\Support\PedidoDeDocumento;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Qué documentos tiene que subir el alumno y la subida de cada uno.
 *
 * El checklist sale de la tabla `document_requirements` (qué se pide, a quién y en qué paso),
 * filtrada por lo que el alumno realmente tiene cargado:
 *  - solo las becas que sigue pidiendo (las retiradas no cuentan);
 *  - solo los pasos que su formulario tiene (un mayor de edad en Transporte no carga madre ni padre);
 *  - a cada persona cargada: el alumno, sus hijos, y madre o padre (o tutora o tutor);
 *  - si madre o padre está ausente, se pide el comprobante de ausencia EN LUGAR de sus documentos;
 *  - los requisitos "solo renovación" solo si el alumno ya tuvo una beca aprobada en otra convocatoria;
 *  - un documento permanente (DNI, plan de estudios) ya subido no se vuelve a pedir; los anuales
 *    (constancias, recibos) se piden en cada inscripción.
 *
 * En el paso de madre o de padre, mientras el alumno todavía no guardó, la pantalla pide los documentos "como si"
 * hubiera elegido ausente (o presente) en el desplegable: `$ausente` de `pedidos()`. Así el pedido cambia en el acto,
 * sin esperar a "Guardar y continuar". La clave del comprobante no depende de que esté guardado, por eso el archivo que
 * se elija antes sirve después de guardar.
 *
 * El comprobante de ausencia queda a nombre del alumno (el ausente no tiene persona cargada) y por eso
 * `documents.subject` distingue el de la madre del del padre.
 *
 * Los documentos de cada hijo se piden en la misma tarjeta donde se carga al hijo (paso "Identidad"): como el hijo
 * todavía no existe, `plantillaDeHijo()` dice qué se le va a pedir (sin persona) para dibujar los campos de antemano.
 *
 * Dónde tocar:
 *  - Qué documento se pide, a quién y en qué paso: tabla `document_requirements` (DocumentRequirementSeeder).
 *  - Qué formatos y tamaños se aceptan, y cómo se guarda el archivo: ArchivoSeguroService.
 *  - Qué personas corresponden a cada requisito: destinatarios().
 */
class DocumentosService
{
    public const COMPROBANTE_DE_AUSENCIA = 'absent_parent_proof';

    public function __construct(
        private readonly InscriptionService $inscripciones,
        private readonly FamiliaService $familia,
        private readonly HijosService $hijos,
        private readonly ArchivoSeguroService $archivos,
    ) {}

    /**
     * Los documentos que se piden en la inscripción (opcionalmente solo los de un paso), con el
     * vigente de cada uno si ya se subió.
     *
     * `$ausente` solo se usa en el paso de madre o de padre: pide los documentos como si esa persona estuviera
     * ausente (true) o presente (false), aunque todavía no se haya guardado. Con null, lo que está guardado.
     *
     * Para el alumno salen solo los de las becas que está completando ahora (ver `InscriptionService::tipoQueRige`);
     * con `$todasLasPedidas`, los de todas las becas que sigue pidiendo (lo usa la administración).
     *
     * @return Collection<int, PedidoDeDocumento>
     */
    public function pedidos(Inscription $inscripcion, ?FormStep $paso = null, ?bool $ausente = null, bool $todasLasPedidas = false): Collection
    {
        $pedidos = $this->pedidosSinDocumento($inscripcion, $paso, $ausente, $todasLasPedidas);

        $vigentes = $this->documentosVigentes($inscripcion, $pedidos);

        return $pedidos
            ->map(fn (PedidoDeDocumento $pedido) => $pedido->conDocumento($this->vigenteDe($pedido, $inscripcion, $vigentes)))
            ->values();
    }

    /**
     * Los documentos que se piden para UNA beca (la administración revisa Estudio y Transporte por separado): los
     * pedidos de la inscripción que esa beca pide (mismo tipo de documento y misma persona: un DNI que piden las dos
     * aparece en las dos; la constancia de ingresos, solo en Estudio).
     *
     * @return Collection<int, PedidoDeDocumento>
     */
    public function pedidosDeLaBeca(Inscription $inscripcion, ScholarshipType $tipo): Collection
    {
        $permitidos = DocumentRequirement::query()
            ->where('scholarship_id', Scholarship::where('code', $tipo->value)->value('id'))
            ->where('stage', DocumentStage::Inscripcion)
            ->whereNotNull('step')
            ->get()
            ->mapWithKeys(fn (DocumentRequirement $requisito) => [$requisito->document_type_id.':'.$requisito->subject->value => true]);

        return $this->pedidos($inscripcion, todasLasPedidas: true)
            ->filter(fn (PedidoDeDocumento $pedido) => $permitidos->has($pedido->tipo->id.':'.$pedido->sujeto->value))
            ->values();
    }

    /**
     * Los documentos que la administración rechazó y siguen sin reemplazarse (el alumno todavía no los corrigió). Con
     * `$tipo`, solo los de esa beca (ver `pedidosDeLaBeca`).
     *
     * @return Collection<int, PedidoDeDocumento>
     */
    public function rechazados(Inscription $inscripcion, ?ScholarshipType $tipo = null): Collection
    {
        return ($tipo === null ? $this->pedidos($inscripcion) : $this->pedidosDeLaBeca($inscripcion, $tipo))
            ->filter(fn (PedidoDeDocumento $pedido) => $pedido->documento?->status === DocumentStatus::Rechazado)
            ->values();
    }

    /**
     * Qué documentos se le piden a CADA hijo (sin ser un hijo en particular): la pantalla los dibuja en la tarjeta de
     * cada hijo, también antes de guardarlo. La clave termina en `:0` porque todavía no hay persona; al guardar al hijo,
     * la pantalla sube cada archivo con la clave real (`tipo:hijo:id`).
     *
     * @return Collection<int, PedidoDeDocumento>
     */
    public function plantillaDeHijo(Inscription $inscripcion): Collection
    {
        $pedidos = [];

        foreach ($this->requisitos($inscripcion, FormStep::Identidad) as $requisito) {
            if ($requisito->subject !== DocumentSubject::Hijo) {
                continue;
            }

            $clave = $requisito->document_type_id.':'.DocumentSubject::Hijo->value.':0';

            if (isset($pedidos[$clave])) {
                $pedidos[$clave] = $requisito->is_required ? $pedidos[$clave]->comoObligatorio() : $pedidos[$clave];

                continue;
            }

            $pedidos[$clave] = new PedidoDeDocumento(
                $clave, $requisito->documentType, DocumentSubject::Hijo, $requisito->step, null,
                $requisito->is_required, false, $requisito->help_text, null,
            );
        }

        return collect(array_values($pedidos));
    }

    /**
     * Lo que impide enviar: los pedidos obligatorios que todavía no tienen documento y los documentos que la
     * administración rechazó (obligatorios o no) y siguen sin reemplazarse. Un documento rechazado no cuenta como subido:
     * hay que cambiarlo (o sacarlo, si era opcional) antes de volver a enviar.
     *
     * @return Collection<int, PedidoDeDocumento>
     */
    public function faltantes(Inscription $inscripcion): Collection
    {
        return $this->pedidos($inscripcion)
            ->filter(fn (PedidoDeDocumento $pedido) => ($pedido->obligatorio && ! $pedido->estaCompleto())
                || $pedido->documento?->status === DocumentStatus::Rechazado)
            ->values();
    }

    public function buscar(Inscription $inscripcion, string $clave): ?PedidoDeDocumento
    {
        return $this->pedidos($inscripcion)->first(fn (PedidoDeDocumento $pedido) => $pedido->clave === $clave);
    }

    /**
     * Guarda el archivo como el documento vigente de ese pedido. Si ya había uno, se reemplaza:
     * se borra el registro y su archivo, para no llenar el servidor.
     *
     * @throws ValidationException si el pedido no está habilitado o el archivo no sirve
     */
    public function subir(Inscription $inscripcion, User $actor, PedidoDeDocumento $pedido, UploadedFile $archivo): Document
    {
        if (! $pedido->habilitado || $pedido->persona === null) {
            throw ValidationException::withMessages(['clave' => 'Primero guardá los datos de esta persona.']);
        }

        // Un documento que la administración ya aprobó no se reemplaza (si hay que cambiarlo, lo rechaza primero).
        if ($pedido->documento?->status === DocumentStatus::Aprobado) {
            throw ValidationException::withMessages(['clave' => 'Este documento ya fue aprobado y no se puede reemplazar.']);
        }

        $guardado = $this->archivos->guardar($archivo, $pedido->tipo, subcarpeta: ArchivoSeguroService::carpetaDe($inscripcion));

        try {
            $nuevo = DB::transaction(function () use ($inscripcion, $actor, $pedido, $archivo, $guardado) {
                $esAnual = $pedido->tipo->owner === DocumentOwner::Inscripcion;

                return Document::create([
                    'document_type_id' => $pedido->tipo->id,
                    'person_id' => $pedido->persona->id,
                    'inscription_id' => $esAnual ? $inscripcion->id : null,
                    'stage' => $esAnual ? DocumentStage::Inscripcion : null,
                    'subject' => $pedido->sujeto,
                    'original_name' => Str::limit(basename(str_replace('\\', '/', $archivo->getClientOriginalName())), 200, ''),
                    'uploaded_by' => $actor->id,
                    ...$guardado,
                ]);
            });
        } catch (Throwable $error) {
            // No quedó registrado: se borra el archivo para no dejar huérfanos.
            Storage::disk($guardado['disk'])->delete($guardado['path']);

            throw $error;
        }

        // Ya quedó guardado el nuevo: recién ahora se borra el anterior (registro y archivo).
        if ($pedido->documento !== null) {
            $this->borrarPorCompleto($pedido->documento);
        }

        return $nuevo;
    }

    /**
     * Saca el documento del pedido y borra su archivo. Devuelve false si
     * ese documento no es el vigente de ningún pedido de esta inscripción.
     */
    public function quitar(Inscription $inscripcion, Document $documento): bool
    {
        $esDeEstaInscripcion = $this->pedidos($inscripcion)
            ->contains(fn (PedidoDeDocumento $pedido) => $pedido->documento?->id === $documento->id);

        if ($esDeEstaInscripcion && $documento->status === DocumentStatus::Aprobado) {
            throw ValidationException::withMessages(['document' => 'Este documento ya fue aprobado y no se puede sacar.']);
        }

        if ($esDeEstaInscripcion) {
            $this->borrarPorCompleto($documento);
        }

        return $esDeEstaInscripcion;
    }

    /**
     * Borra el registro y el archivo. Hasta que un administrador revise, no hace falta guardar versiones viejas.
     */
    private function borrarPorCompleto(Document $documento): void
    {
        Storage::disk($documento->disk)->delete($documento->path);
        $documento->forceDelete();
    }

    /**
     * ¿Puede este usuario ver el archivo? Solo si es suyo o de una persona de su inscripción
     * (madre, padre, hijo), y si es un documento anual, de esta inscripción.
     */
    public function puedeVer(User $usuario, Document $documento): bool
    {
        $persona = $usuario->person;

        if ($persona === null) {
            return false;
        }

        if ($documento->person_id === $persona->id) {
            return $documento->inscription_id === null
                || $persona->inscriptions()->whereKey($documento->inscription_id)->exists();
        }

        $inscripcion = $this->inscripciones->currentFor($usuario);

        if ($inscripcion === null || ! in_array($documento->inscription_id, [null, $inscripcion->id], true)) {
            return false;
        }

        return $inscripcion->householdMembers()->where('person_id', $documento->person_id)->exists();
    }

    /**
     * ¿Puede un administrador ver el archivo? Tiene que tener el permiso de ver inscripciones y el
     * documento tiene que ser de una inscripción ya enviada: si es anual, de esa inscripción; si es
     * permanente (DNI, plan de estudios), de alguien que figure en una inscripción enviada, como
     * alumno o como familiar. Los borradores no se ven.
     */
    public function puedeVerComoAdministrador(User $usuario, Document $documento): bool
    {
        if (! $usuario->can(UserPermission::VerInscripciones->value)) {
            return false;
        }

        // La imagen del CBU muestra el número entero: la ve solo quien puede ver las cuentas de cobro.
        if ($documento->documentType->code === CuentaDeCobroService::CODIGO_IMAGEN && ! $usuario->can(UserPermission::VerCuentas->value)) {
            return false;
        }

        if ($documento->inscription_id !== null) {
            return Inscription::enviada()->whereKey($documento->inscription_id)->exists();
        }

        return Inscription::enviada()
            ->where(fn ($consulta) => $consulta
                ->where('applicant_person_id', $documento->person_id)
                ->orWhereHas('householdMembers', fn ($miembros) => $miembros->where('person_id', $documento->person_id)))
            ->exists();
    }

    /**
     * Los pedidos sin buscar todavía si tienen documento.
     *
     * @return Collection<int, PedidoDeDocumento>
     */
    private function pedidosSinDocumento(Inscription $inscripcion, ?FormStep $paso, ?bool $ausente = null, bool $todasLasPedidas = false): Collection
    {
        // Solo tiene sentido en el paso de madre o de padre (en el de Transporte no se puede estar ausente).
        $ausente = in_array($paso, [FormStep::Madre, FormStep::Padre], true) ? $ausente : null;

        $pedidos = [];

        foreach ($this->requisitos($inscripcion, $paso, $todasLasPedidas) as $requisito) {
            foreach ($this->destinatarios($inscripcion, $requisito, $ausente) as [$persona, $sujeto, $habilitado]) {
                $clave = $requisito->document_type_id.':'.$sujeto->value.':'.($persona?->id ?? 0);

                // Si dos becas piden lo mismo se pide una vez; basta que una lo exija para que sea obligatorio.
                if (isset($pedidos[$clave])) {
                    if ($requisito->is_required) {
                        $pedidos[$clave] = $pedidos[$clave]->comoObligatorio();
                    }

                    continue;
                }

                $pedidos[$clave] = new PedidoDeDocumento(
                    $clave, $requisito->documentType, $sujeto, $requisito->step, $persona,
                    $requisito->is_required, $habilitado, $requisito->help_text, null,
                );
            }
        }

        return collect(array_values($pedidos));
    }

    /**
     * Los requisitos que corresponden a esta inscripción (opcionalmente solo los de un paso): de las becas que está
     * completando (o de todas las pedidas, con `$todasLasPedidas`), de los pasos que su formulario tiene y de renovación solo si ya tuvo una beca aprobada.
     *
     * @return Collection<int, DocumentRequirement>
     */
    private function requisitos(Inscription $inscripcion, ?FormStep $paso, bool $todasLasPedidas = false): Collection
    {
        $becas = $this->inscripciones->becasDelFormulario($inscripcion, $todasLasPedidas)->pluck('scholarship_id');

        $familiares = $this->familia->casillerosAPedir($inscripcion, $todasLasPedidas);
        $esRenovacion = $this->esRenovacion($inscripcion);

        return DocumentRequirement::query()
            ->with('documentType')
            ->whereIn('scholarship_id', $becas)
            ->where('stage', DocumentStage::Inscripcion)
            ->whereNotNull('step')
            ->when($paso, fn ($consulta) => $consulta->where('step', $paso))
            ->orderBy('sort')
            ->get()
            ->filter(fn (DocumentRequirement $requisito) => $this->corresponde($requisito, $familiares, $esRenovacion))
            ->values();
    }

    /**
     * @param  list<FamilySlot>  $familiares  los casilleros de familiar que el formulario del alumno pide completar
     */
    private function corresponde(DocumentRequirement $requisito, array $familiares, bool $esRenovacion): bool
    {
        if ($requisito->applies_to === DocumentAppliesTo::Renovacion && ! $esRenovacion) {
            return false;
        }

        // Un paso de familiar que el formulario del alumno no tiene (madre en Transporte, etc.).
        $casilleroDelPaso = FamilySlot::tryFrom($requisito->step->value);

        return $casilleroDelPaso === null || in_array($casilleroDelPaso, $familiares, true);
    }

    /**
     * A quién se le pide este requisito: una lista de [persona, sujeto, habilitado].
     *
     * Una persona null con habilitado false es alguien que todavía no se cargó: se muestra el pedido
     * pero no se puede subir hasta que se guarden sus datos.
     *
     * @return list<array{0: ?Person, 1: DocumentSubject, 2: bool}>
     */
    private function destinatarios(Inscription $inscripcion, DocumentRequirement $requisito, ?bool $ausente = null): array
    {
        $alumno = $inscripcion->applicant;

        if ($requisito->subject === DocumentSubject::Alumno) {
            return [[$alumno, DocumentSubject::Alumno, true]];
        }

        if ($requisito->subject === DocumentSubject::Hijo) {
            return $this->hijos->listar($inscripcion)
                ->filter(fn (HouseholdMember $hijo) => $hijo->person !== null)
                ->map(fn (HouseholdMember $hijo) => [$hijo->person, DocumentSubject::Hijo, true])
                ->values()
                ->all();
        }

        // Madre o padre. En Transporte se carga a UNA persona en el paso "progenitor", y puede ser la madre o el
        // padre: solo se piden los documentos de lo que eligió. Si todavía no cargó a nadie, se muestra un único
        // pedido (el de "madre") sin persona, que se habilita cuando guarde los datos.
        if ($requisito->step === FormStep::Progenitor) {
            $miembro = $this->familia->obtener($inscripcion, FamilySlot::Progenitor);

            if (($miembro?->relationship->value ?? DocumentSubject::Madre->value) !== $requisito->subject->value) {
                return [];
            }
        } else {
            $miembro = $this->familia->obtener($inscripcion, FamilySlot::from($requisito->subject->value));
        }

        $esComprobante = $requisito->documentType->code === self::COMPROBANTE_DE_AUSENCIA;

        // Lo que la pantalla está mostrando ($ausente) manda sobre lo guardado.
        $estaAusente = $ausente ?? ($miembro !== null && $miembro->is_absent);

        if ($estaAusente) {
            return $esComprobante ? [[$alumno, $requisito->subject, true]] : [];
        }

        if ($esComprobante) {
            return [];
        }

        // Si todavía no se cargó a esa persona, el pedido se muestra pero no se puede subir hasta guardar sus datos.
        $persona = $miembro?->person;

        return [[$persona, $requisito->subject, $persona !== null]];
    }

    /**
     * Todos los documentos que podrían ser el vigente de alguno de los pedidos (una sola consulta).
     *
     * @param  Collection<int, PedidoDeDocumento>  $pedidos
     * @return Collection<int, Document>
     */
    private function documentosVigentes(Inscription $inscripcion, Collection $pedidos): Collection
    {
        $personas = $pedidos->map(fn (PedidoDeDocumento $pedido) => $pedido->persona?->id)->filter()->unique();

        if ($personas->isEmpty()) {
            return collect();
        }

        return Document::query()
            ->whereIn('person_id', $personas)
            ->whereIn('document_type_id', $pedidos->map(fn (PedidoDeDocumento $pedido) => $pedido->tipo->id)->unique())
            ->where(fn ($consulta) => $consulta->whereNull('inscription_id')->orWhere('inscription_id', $inscripcion->id))
            ->orderByDesc('id')
            ->get();
    }

    /**
     * El documento vigente de un pedido: el último subido de esa persona y tipo. Los anuales
     * tienen que ser de esta inscripción; los permanentes valen de cualquier año. Si el documento
     * queda a nombre del alumno (el comprobante de ausencia), también tiene que ser del mismo familiar. Los demás (el DNI,
     * por ejemplo) son de la persona y valen sin importar con qué rol se subieron: quien figura como madre o padre en la
     * inscripción de un hijo y después se inscribe él, no tiene que volver a subir su DNI.
     *
     * @param  Collection<int, Document>  $documentos
     */
    private function vigenteDe(PedidoDeDocumento $pedido, Inscription $inscripcion, Collection $documentos): ?Document
    {
        if ($pedido->persona === null) {
            return null;
        }

        $esAnual = $pedido->tipo->owner === DocumentOwner::Inscripcion;
        // Solo el comprobante de ausencia queda a nombre del alumno y se distingue por familiar (madre o padre).
        $seDistingueElSujeto = $pedido->tipo->code === self::COMPROBANTE_DE_AUSENCIA
            && $pedido->persona->id === $inscripcion->applicant_person_id;

        return $documentos->first(function (Document $documento) use ($pedido, $inscripcion, $esAnual, $seDistingueElSujeto) {
            return $documento->person_id === $pedido->persona->id
                && $documento->document_type_id === $pedido->tipo->id
                && ($esAnual
                    ? $documento->inscription_id === $inscripcion->id && $documento->stage === DocumentStage::Inscripcion
                    : $documento->inscription_id === null)
                && (! $seDistingueElSujeto || $documento->subject === $pedido->sujeto);
        });
    }

    /**
     * Renovación: el alumno ya tuvo una beca aprobada en otra convocatoria.
     */
    private function esRenovacion(Inscription $inscripcion): bool
    {
        return Inscription::renovacion()->whereKey($inscripcion->id)->exists();
    }
}
