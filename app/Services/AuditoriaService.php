<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\InscriptionEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * La auditoría: deja asentado quién hizo qué cambio importante en el panel (usuarios, roles, permisos, fechas de las
 * convocatorias y descargas de archivos con datos), para poder consultarlo después en `/admin/auditoria`.
 *
 * Cada servicio que hace un cambio importante llama a `registrar()`. **En `data` nunca van datos personales de los
 * alumnos** (ni nombres, ni DNI, ni CBU): solo ids, roles, fechas, cantidades y filtros.
 *
 * Dónde tocar: qué hechos existen, en `App\Enums\AuditEvent`; cómo se explica cada uno en palabras, en `describir()`;
 * qué filtros tiene la pantalla, en `listar()`.
 *
 * El historial de cada inscripción (quién revisó un documento, quién decidió una beca, quién miró una cuenta de cobro...)
 * se consulta en la misma pantalla de auditoría: `listarHistorialDeInscripciones()`. No se muestra en la ficha de la inscripción.
 */
class AuditoriaService
{
    private const POR_PAGINA = 25;

    /** Nombre de cada dato de un requisito, al explicar un cambio. */
    private const ETIQUETAS_DE_REQUISITO = [
        'is_required' => 'Obligatorio',
        'applies_to' => 'Se pide',
        'help_text' => 'Ayuda',
        'sort' => 'Orden',
    ];

    /** Nombre de cada dato de un tipo de documento, al explicar un cambio. */
    private const ETIQUETAS_DE_TIPO = [
        'name' => 'Nombre',
        'description' => 'Descripción',
        'allowed_formats' => 'Formatos',
        'max_kb' => 'Tamaño máximo del PDF (KB)',
    ];

    /** Cómo se llama cada fecha de una convocatoria al explicar un cambio. */
    private const NOMBRES_DE_FECHA = [
        'opens_at' => 'Apertura',
        'closes_at' => 'Cierre',
        'follow_up_opens_at' => 'Apertura del seguimiento',
        'follow_up_closes_at' => 'Cierre del seguimiento',
    ];

    /**
     * Asienta un hecho. `$sujeto` es sobre quién o qué fue (un usuario, una convocatoria), si corresponde.
     *
     * @param  array<string, mixed>  $datos  el detalle, sin datos personales de los alumnos
     */
    public function registrar(AuditEvent $evento, ?User $actor, ?Model $sujeto = null, array $datos = []): AuditLog
    {
        return AuditLog::create([
            'actor_id' => $actor?->id,
            'event' => $evento,
            'subject_type' => $sujeto?->getMorphClass(),
            'subject_id' => $sujeto?->getKey(),
            'data' => $datos === [] ? null : $datos,
        ]);
    }

    /**
     * El listado de la pantalla, lo más nuevo primero.
     *
     * @param  array{evento?: string, buscar?: string, desde?: string, hasta?: string}  $filtros
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = AuditLog::query()->with([
            'actor.person',
            'subject' => fn (MorphTo $sujeto) => $sujeto->morphWith([User::class => ['person']]),
        ]);

        if (isset($filtros['evento'])) {
            $consulta->where('event', $filtros['evento']);
        }

        if (isset($filtros['buscar'])) {
            $texto = '%'.addcslashes($filtros['buscar'], '%_\\').'%';

            $consulta->whereHas('actor', fn (Builder $actor) => $actor
                ->where('email', 'like', $texto)
                ->orWhereHas('person', fn (Builder $persona) => $persona->buscar($filtros['buscar'])));
        }

        if (isset($filtros['desde'])) {
            $consulta->whereDate('created_at', '>=', $filtros['desde']);
        }

        if (isset($filtros['hasta'])) {
            $consulta->whereDate('created_at', '<=', $filtros['hasta']);
        }

        return $consulta->orderByDesc('id')->paginate(self::POR_PAGINA)->withQueryString();
    }

    /**
     * El historial de todas las inscripciones (los eventos de `inscription_events`), lo más nuevo primero. Es lo que antes se
     * veía al pie de cada ficha; ahora vive solo acá.
     *
     * @param  array{tipo?: string, buscar?: string, inscripcion?: string, desde?: string, hasta?: string}  $filtros
     * @return LengthAwarePaginator<int, InscriptionEvent>
     */
    public function listarHistorialDeInscripciones(array $filtros): LengthAwarePaginator
    {
        $consulta = InscriptionEvent::query()->with([
            'actor.person',
            'inscription' => fn ($inscripcion) => $inscripcion->withTrashed()->with('applicant'),
        ]);

        if (isset($filtros['tipo'])) {
            $consulta->where('type', $filtros['tipo']);
        }

        if (isset($filtros['buscar'])) {
            $texto = '%'.addcslashes($filtros['buscar'], '%_\\').'%';

            $consulta->whereHas('actor', fn (Builder $actor) => $actor
                ->where('email', 'like', $texto)
                ->orWhereHas('person', fn (Builder $persona) => $persona->buscar($filtros['buscar'])));
        }

        // La inscripción se busca por su número (BEC-2026-...) o por el nombre o el DNI del alumno.
        if (isset($filtros['inscripcion'])) {
            $texto = '%'.addcslashes($filtros['inscripcion'], '%_\\').'%';

            $consulta->whereHas('inscription', fn (Builder $inscripcion) => $inscripcion
                ->withTrashed()
                ->where(fn (Builder $donde) => $donde
                    ->where('reference', 'like', $texto)
                    ->orWhereHas('applicant', fn (Builder $persona) => $persona->buscar($filtros['inscripcion']))));
        }

        if (isset($filtros['desde'])) {
            $consulta->whereDate('created_at', '>=', $filtros['desde']);
        }

        if (isset($filtros['hasta'])) {
            $consulta->whereDate('created_at', '<=', $filtros['hasta']);
        }

        return $consulta->orderByDesc('id')->paginate(self::POR_PAGINA)->withQueryString();
    }

    /**
     * Qué pasó, en una frase para leer en la pantalla.
     */
    public function describir(AuditLog $registro): string
    {
        $datos = $registro->data ?? [];
        $sujeto = $this->nombreDelSujeto($registro);

        return match ($registro->event) {
            AuditEvent::UsuarioRegistrado => "Registró a {$sujeto} como ".$this->rol($datos['rol'] ?? null).'.',
            AuditEvent::RolCambiado => "Cambió el rol de {$sujeto}: ".$this->rol($datos['rol_anterior'] ?? null).' → '.$this->rol($datos['rol_nuevo'] ?? null).'.',
            AuditEvent::PermisosCambiados => "Cambió los permisos extra de {$sujeto}. ".$this->diferenciaDePermisos($datos),
            AuditEvent::UsuarioDeshabilitado => "Deshabilitó la cuenta de {$sujeto}.",
            AuditEvent::UsuarioHabilitado => "Habilitó la cuenta de {$sujeto}.",
            AuditEvent::EnlaceDeClaveReenviado => "Le reenvió a {$sujeto} el enlace para elegir su clave.",
            AuditEvent::ConvocatoriaCreada => "Creó la convocatoria {$sujeto}. ".$this->fechas($datos['despues'] ?? []),
            AuditEvent::ConvocatoriaModificada => "Modificó la convocatoria {$sujeto}. ".$this->cambiosDeConvocatoria($datos),
            AuditEvent::InstitucionCreada => 'Agregó la institución '.($datos['nombre'] ?? $sujeto).'.',
            AuditEvent::InstitucionModificada => 'Modificó la institución '.($datos['nombre'] ?? $sujeto).'. '.$this->cambiosDeInstitucion($datos),
            AuditEvent::InstitucionUnificada => 'Unificó la institución «'.($datos['origen'] ?? '—').'» con «'.($datos['destino'] ?? $sujeto).'»: pasaron '.(int) ($datos['inscripciones'] ?? 0).' inscripciones.',
            AuditEvent::InstitucionEliminada => 'Eliminó la institución «'.($datos['nombre'] ?? '—').'».',
            AuditEvent::RequisitoCreado => 'Agregó el requisito: '.($datos['descripcion'] ?? '—').'.',
            AuditEvent::RequisitoModificado => 'Modificó el requisito: '.($datos['descripcion'] ?? '—').'. '.$this->cambios($datos, self::ETIQUETAS_DE_REQUISITO),
            AuditEvent::RequisitoEliminado => 'Eliminó el requisito: '.($datos['descripcion'] ?? '—').'.',
            AuditEvent::TipoDeDocumentoCreado => 'Agregó el tipo de documento «'.($datos['nombre'] ?? $sujeto).'».',
            AuditEvent::TipoDeDocumentoModificado => 'Modificó el tipo de documento «'.($datos['nombre'] ?? $sujeto).'». '.$this->cambios($datos, self::ETIQUETAS_DE_TIPO),
            AuditEvent::TipoDeDocumentoEliminado => 'Eliminó el tipo de documento «'.($datos['nombre'] ?? '—').'».',
            AuditEvent::CuentasExportadas, AuditEvent::InscripcionesExportadas, AuditEvent::AprobadasSinCuentaExportadas => $this->descarga($datos),
            AuditEvent::PersonaCorregida => 'Corrigió '.$this->datosCorregidos($datos).' de la persona n.º '.($registro->subject_id ?? '—').'.',
            AuditEvent::DniCambiado => $this->dniCambiado($registro, $datos),
        };
    }

    /**
     * El nombre de la persona o cosa sobre la que fue el hecho, o "—" si no hay (o ya no existe).
     */
    public function nombreDelSujeto(AuditLog $registro): string
    {
        $sujeto = $registro->subject;

        return match (true) {
            $sujeto instanceof User => $sujeto->display_name,
            $sujeto instanceof Model && isset($sujeto->name) => $sujeto->name,
            default => '—',
        };
    }

    /**
     * Quién cambió el DNI: la propia persona (desde su perfil) o la administración. Nunca los números.
     *
     * @param  array<string, mixed>  $datos
     */
    private function dniCambiado(AuditLog $registro, array $datos): string
    {
        $persona = 'la persona n.º '.($registro->subject_id ?? '—');
        $borroElCuil = match ($datos['cuil'] ?? null) {
            'cambiado' => ' También se corrigió su CUIL.',
            'borrado' => ' Se borró su CUIL: lo tiene que volver a cargar.',
            default => '',
        };

        return ($datos['por'] ?? '') === 'la propia persona'
            ? ucfirst($persona).' cambió su propio DNI.'.$borroElCuil
            : "Cambió el DNI de {$persona}.".$borroElCuil;
    }

    /**
     * "el nombre y la fecha de nacimiento": qué datos de una persona se corrigieron (solo cuáles, nunca los valores).
     *
     * @param  array<string, mixed>  $datos
     */
    private function datosCorregidos(array $datos): string
    {
        $nombres = [
            'first_name' => 'el nombre',
            'last_name' => 'el apellido',
            'birth_date' => 'la fecha de nacimiento',
        ];

        $corregidos = array_values(array_filter(array_map(fn (string $campo) => $nombres[$campo] ?? null, $datos['campos'] ?? [])));

        return match (count($corregidos)) {
            0 => 'datos',
            1 => $corregidos[0],
            default => implode(', ', array_slice($corregidos, 0, -1)).' y '.end($corregidos),
        };
    }

    private function rol(?string $valor): string
    {
        return ($valor === null ? null : UserRole::tryFrom($valor)?->label()) ?? 'sin rol';
    }

    /**
     * "Se dieron: ver cuentas. Se sacaron: exportar cuentas."
     *
     * @param  array<string, mixed>  $datos
     */
    private function diferenciaDePermisos(array $datos): string
    {
        $antes = $datos['permisos_anteriores'] ?? [];
        $despues = $datos['permisos_nuevos'] ?? [];

        $dados = array_diff($despues, $antes);
        $sacados = array_diff($antes, $despues);

        $partes = [];

        if ($dados !== []) {
            $partes[] = 'Se dieron: '.$this->nombresDePermisos($dados).'.';
        }

        if ($sacados !== []) {
            $partes[] = 'Se sacaron: '.$this->nombresDePermisos($sacados).'.';
        }

        return implode(' ', $partes);
    }

    /**
     * @param  array<int, string>  $permisos
     */
    private function nombresDePermisos(array $permisos): string
    {
        return implode(', ', array_map(
            fn (string $permiso) => mb_strtolower(UserPermission::tryFrom($permiso)?->label() ?? $permiso),
            $permisos,
        ));
    }

    /**
     * Las fechas de una convocatoria, una por línea de texto.
     *
     * @param  array<string, mixed>  $estado  nombre y fechas
     */
    private function fechas(array $estado): string
    {
        $partes = [];

        foreach (self::NOMBRES_DE_FECHA as $campo => $nombre) {
            if (! empty($estado[$campo])) {
                $partes[] = "{$nombre}: ".$this->fecha($estado[$campo]);
            }
        }

        return implode(' · ', $partes);
    }

    /**
     * "Cierre: 15/03/2027 23:59 → 30/04/2027 23:59." Solo lo que cambió.
     *
     * @param  array<string, mixed>  $datos
     */
    private function cambiosDeConvocatoria(array $datos): string
    {
        $antes = $datos['antes'] ?? [];
        $despues = $datos['despues'] ?? [];
        $cambios = [];

        if (($antes['name'] ?? null) !== ($despues['name'] ?? null)) {
            $cambios[] = 'Nombre: «'.($antes['name'] ?? '').'» → «'.($despues['name'] ?? '').'»';
        }

        foreach (self::NOMBRES_DE_FECHA as $campo => $nombre) {
            if (($antes[$campo] ?? null) !== ($despues[$campo] ?? null)) {
                $cambios[] = "{$nombre}: ".$this->fecha($antes[$campo] ?? null).' → '.$this->fecha($despues[$campo] ?? null);
            }
        }

        return implode(' · ', $cambios);
    }

    /**
     * "Nombre: «A» → «B» · Orden: 3 → 5 · Activa: sí → no". Solo lo que cambió.
     *
     * @param  array<string, mixed>  $datos
     */
    private function cambiosDeInstitucion(array $datos): string
    {
        $antes = $datos['antes'] ?? [];
        $despues = $datos['despues'] ?? [];
        $cambios = [];

        if (($antes['name'] ?? null) !== ($despues['name'] ?? null)) {
            $cambios[] = 'Nombre: «'.($antes['name'] ?? '').'» → «'.($despues['name'] ?? '').'»';
        }

        if (($antes['sort'] ?? null) !== ($despues['sort'] ?? null)) {
            $cambios[] = 'Orden: '.($antes['sort'] ?? '—').' → '.($despues['sort'] ?? '—');
        }

        if (($antes['is_active'] ?? null) !== ($despues['is_active'] ?? null)) {
            $cambios[] = 'Activa: '.(($antes['is_active'] ?? false) ? 'sí' : 'no').' → '.(($despues['is_active'] ?? false) ? 'sí' : 'no');
        }

        return implode(' · ', $cambios);
    }

    /**
     * "Obligatorio: sí → no · Orden: 3 → 5". Compara `antes` y `despues` de los datos y cuenta solo lo que cambió.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<string, string>  $etiquetas  dato => cómo se llama en la frase
     */
    private function cambios(array $datos, array $etiquetas): string
    {
        $antes = $datos['antes'] ?? [];
        $despues = $datos['despues'] ?? [];
        $cambios = [];

        foreach ($etiquetas as $campo => $etiqueta) {
            if (($antes[$campo] ?? null) !== ($despues[$campo] ?? null)) {
                $cambios[] = "{$etiqueta}: ".$this->valorLegible($antes[$campo] ?? null).' → '.$this->valorLegible($despues[$campo] ?? null);
            }
        }

        return implode(' · ', $cambios);
    }

    private function valorLegible(mixed $valor): string
    {
        return match (true) {
            is_bool($valor) => $valor ? 'sí' : 'no',
            $valor === null || $valor === '' => '—',
            $valor === 'renovacion' => 'solo en la renovación',
            default => Str::limit((string) $valor, 60),
        };
    }

    private function fecha(?string $fecha): string
    {
        return $fecha === null ? 'sin fecha' : Carbon::parse($fecha)->format('d/m/Y H:i');
    }

    /**
     * "Descargó 120 filas (beca: Estudio, estado: aprobada)."
     *
     * @param  array<string, mixed>  $datos
     */
    private function descarga(array $datos): string
    {
        $filas = (int) ($datos['filas'] ?? 0);
        $texto = 'Descargó '.$filas.($filas === 1 ? ' fila' : ' filas');

        $filtros = [];

        foreach (['beca' => 'beca', 'estado' => 'estado', 'cuenta' => 'cuenta'] as $clave => $nombre) {
            if (! empty($datos[$clave]) && ! in_array($datos[$clave], ['todas', 'todos'], true)) {
                $filtros[] = "{$nombre}: {$datos[$clave]}";
            }
        }

        return $texto.($filtros === [] ? '.' : ' ('.implode(', ', $filtros).').');
    }
}
