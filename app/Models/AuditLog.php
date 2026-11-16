<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Un hecho de la auditoría: quién (`actor`) hizo qué (`event`) sobre qué o quién (`subject`), con su detalle (`data`).
 * Se crea con `App\Services\AuditoriaService::registrar` y **nunca se modifica ni se borra**.
 */
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /** Solo tiene fecha de creación: un registro no se edita. */
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'actor_id',
        'event',
        'subject_type',
        'subject_id',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Un registro de auditoría no se modifica.'));
        static::deleting(fn () => throw new LogicException('Un registro de auditoría no se borra.'));
    }

    /**
     * Quién lo hizo.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Sobre qué o quién (un usuario, una convocatoria). Los nombres cortos están en `AppServiceProvider` (`morphMap`).
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
