<?php

namespace App\Enums;

/**
 * Único estado de cada beca pedida en una inscripción (inscription_scholarships.status). Los valores se guardan en español.
 */
enum ScholarshipStatus: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case Incompleta = 'incompleta';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Retirada = 'retirada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::EnRevision => 'En revisión',
            self::Incompleta => 'Incompleta',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
            self::Retirada => 'Retirada',
        };
    }

    /**
     * Color de la etiqueta (x-ui.badge).
     */
    public function tone(): string
    {
        return match ($this) {
            self::EnRevision, self::Aprobada => 'brand',
            self::Incompleta, self::Rechazada => 'accent',
            self::Borrador, self::Retirada => 'neutral',
        };
    }

    /**
     * Aspecto de la tarjeta para este estado (null = todavía no empezó), por pieza: ['borde' => 'border-sky-200', 'titulo' => ...].
     * La tabla está en config/becas.php → `aspecto_por_estado`: ahí se cambian los colores y textos, y se agregan piezas.
     *
     * @return array<string, string>
     */
    public static function aspecto(?self $estado): array
    {
        return config('becas.aspecto_por_estado.'.($estado?->value ?? 'sin_iniciar'), []);
    }

    /**
     * Texto del botón de la tarjeta una vez pedida la beca.
     */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Borrador => 'Continuar',
            self::Incompleta => 'Corregir',
            self::Retirada => 'Inscribirme',
            default => 'Ver estado',
        };
    }

    /**
     * Mientras no haya decisión final, el alumno puede darse de baja de la beca.
     */
    public function canWithdraw(): bool
    {
        return in_array($this, [self::Borrador, self::EnRevision, self::Incompleta], true);
    }

    /**
     * El alumno puede completar o corregir el formulario cuando esté en borrador
     *o incompleta.
     */
    public function canEdit(bool $callIsOpen): bool
    {
        return match ($this) {
            self::Borrador => $callIsOpen,
            self::Incompleta => true,
            default => false,
        };
    }

    /**
     * Los estados de una beca ya enviada: lo que ven los administradores (los borradores y las retiradas no).
     *
     * @return list<self>
     */
    public static function enviadas(): array
    {
        return [self::EnRevision, self::Incompleta, self::Aprobada, self::Rechazada];
    }

    /**
     * Lo que un administrador puede decidir sobre una beca ya enviada: aprobarla, pedir correcciones
     * ("incompleta") o rechazarla. Pasar a "en revisión" lo hace el alumno al reenviar.
     *
     * @return list<self>
     */
    public static function decisiones(): array
    {
        return [self::Aprobada, self::Incompleta, self::Rechazada];
    }

    /**
     * Al decidir este estado hay que escribirle una observación al alumno: qué falta corregir
     * ("incompleta") o por qué no se aprobó ("rechazada"). Al aprobar es opcional.
     */
    public function pideObservacion(): bool
    {
        return in_array($this, [self::Incompleta, self::Rechazada], true);
    }

    /**
     * La beca sigue "pedida" (todas menos la que el alumno retiró).
     */
    public function isRequested(): bool
    {
        return $this !== self::Retirada;
    }
}
