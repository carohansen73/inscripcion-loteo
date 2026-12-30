<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Enums\UserRole;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\User;
use App\Notifications\InscripcionActualizada;
use App\Notifications\InscripcionesWeb;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Decide a quién y cuándo se le avisa por mail. Los textos están en app/Notifications y resources/views/emails. */
class AvisosPorMailService
{
    public const APERTURA = 'aviso_apertura';

    public const CIERRE = 'aviso_cierre';

    /** Horas durante las que se avisa una apertura o un cierre por fecha. Más viejo que eso ya no es novedad. */
    private const VENTANA_HORAS = 24;

    /**
     * Avisa si cambió el estado o hay una observación nueva. Va al email de la cuenta o, si no tiene, al de contacto.
     * Devuelve la aclaración para mostrarle a la oficina ('' si no había nada que avisar).
     */
    public function inscripcionActualizada(Inscripcion $inscripcion, EstadoInscripcion $estadoAnterior, ?string $mensajeAnterior): string
    {
        $cambioElEstado = $inscripcion->estado !== $estadoAnterior;
        $mensaje = $inscripcion->mensaje_oficina;
        $mensajeNuevo = filled($mensaje) && trim($mensaje) !== trim((string) $mensajeAnterior);

        if (! $cambioElEstado && ! $mensajeNuevo) {
            return '';
        }

        $persona = $inscripcion->solicitante()->with('usuario')->first();
        $usuario = $persona?->usuario;

        if ($usuario?->isDisabled()) {
            return ' No se le avisó por mail: su cuenta está deshabilitada.';
        }

        $email = $usuario?->email ?? $persona?->email;

        if (blank($email)) {
            return ' No se le avisó por mail: no tiene un email cargado.';
        }

        // Una observación vieja solo se repite si explica el estado nuevo.
        $explica = in_array($inscripcion->estado, [EstadoInscripcion::Incompleta, EstadoInscripcion::Rechazada], true);

        $aviso = new InscripcionActualizada(
            estado: $inscripcion->estado,
            cambioElEstado: $cambioElEstado,
            mensaje: $mensajeNuevo || $explica ? $mensaje : null,
            nombre: $persona->nombre,
            tieneCuenta: $usuario !== null,
        );

        $usuario ? $usuario->notify($aviso) : Notification::route('mail', $email)->notify($aviso);

        return " Se le avisa por mail a {$email}.";
    }

    /** Después de un cambio hecho a mano en el panel. Devuelve la aclaración para la oficina. */
    public function convocatoriaCambiada(Convocatoria $convocatoria, bool $estabaAbierta, ?User $actor): string
    {
        $abierta = $convocatoria->estaAbierta();
        $cerrada = $convocatoria->cerrada_manualmente || now()->greaterThan($convocatoria->cierre);

        // Si pasó a "todavía no abrió" no es un cierre: no hay nada que avisar.
        if ($abierta === $estabaAbierta || (! $abierta && ! $cerrada)) {
            return '';
        }

        $cantidad = $this->avisarATodos($convocatoria, $abierta, $actor);

        return " Se les avisa por mail a los ciudadanos con cuenta ({$cantidad}).";
    }

    /**
     * Apertura o cierre que ocurrió solo, por la fecha. Lo llama `loteo:avisar-convocatoria` cada pocos minutos;
     * lo ya avisado queda en la auditoría, así que no se repite.
     */
    public function convocatoriaPorFecha(): int
    {
        return DB::transaction(function () {
            $convocatoria = Convocatoria::vigente();

            if (! $convocatoria || $convocatoria->cerrada_manualmente) {
                return 0;
            }

            // Bloquea la fila: si justo se la cambia desde el panel, no salen dos avisos.
            $convocatoria = Convocatoria::whereKey($convocatoria->id)->lockForUpdate()->first();
            $desde = now()->subHours(self::VENTANA_HORAS);
            $ultimo = Auditoria::where('sujeto_tipo', 'convocatoria')->where('sujeto_id', $convocatoria->id)
                ->whereIn('evento', [self::APERTURA, self::CIERRE])->latest('id')->first();

            if ($convocatoria->estaAbierta()) {
                $yaAvisada = $ultimo?->evento === self::APERTURA && $ultimo->fecha->gte($convocatoria->apertura->startOfSecond());

                return ! $yaAvisada && $convocatoria->apertura->gte($desde) ? $this->avisarATodos($convocatoria, true) : 0;
            }

            $cerroHacePoco = now()->greaterThan($convocatoria->cierre) && $convocatoria->cierre->gte($desde);

            return $cerroHacePoco && $ultimo?->evento !== self::CIERRE ? $this->avisarATodos($convocatoria, false) : 0;
        });
    }

    /** Cuántos ciudadanos reciben los avisos de apertura y cierre: cuenta activa y email verificado. */
    public function cantidadDeCiudadanos(): int
    {
        return $this->ciudadanos()->count();
    }

    private function ciudadanos()
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', UserRole::Ciudadano->value))
            ->whereNull('disabled_at')
            ->whereNotNull('email_verified_at');
    }

    private function avisarATodos(Convocatoria $convocatoria, bool $abiertas, ?User $actor = null): int
    {
        $porMinuto = max(1, (int) config('loteo.mails.por_minuto'));
        $cierre = $abiertas ? $convocatoria->cierre->format('d/m/Y \a \l\a\s H:i') : null;
        $enviados = 0;

        // Se reparten en el tiempo para no pasar el límite del servidor de correo.
        foreach ($this->ciudadanos()->lazyById() as $usuario) {
            $usuario->notify((new InscripcionesWeb($abiertas, $cierre))->delay(now()->addMinutes(intdiv($enviados, $porMinuto))));
            $enviados++;
        }

        Auditoria::create([
            'actor_id' => $actor?->id,
            'evento' => $abiertas ? self::APERTURA : self::CIERRE,
            'sujeto_tipo' => 'convocatoria',
            'sujeto_id' => $convocatoria->id,
            'datos' => ['destinatarios' => $enviados],
        ]);

        return $enviados;
    }
}
