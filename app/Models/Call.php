<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CallFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Convocatoria anual. No tiene estado: está abierta o cerrada según las fechas.
 */
class Call extends Model
{
    /** @use HasFactory<CallFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'year',
        'name',
        'opens_at',
        'closes_at',
        'follow_up_opens_at',
        'follow_up_closes_at',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'follow_up_opens_at' => 'datetime',
            'follow_up_closes_at' => 'datetime',
        ];
    }

    /**
     * La convocatoria que se muestra hoy: la última que ya abrió o, si ninguna abrió, la próxima.
     */
    public static function current(): ?self
    {
        return static::query()->where('opens_at', '<=', now())->orderByDesc('year')->first()
            ?? static::query()->orderBy('opens_at')->first();
    }

    /**
     * Cómo está la inscripción en ese momento: `proxima` (todavía no abrió), `abierta` o `cerrada`.
     */
    public function estado(?CarbonInterface $at = null): string
    {
        $at ??= now();

        return match (true) {
            $at->lessThan($this->opens_at) => 'proxima',
            $this->isOpen($at) => 'abierta',
            default => 'cerrada',
        };
    }

    public function isOpen(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $at->greaterThanOrEqualTo($this->opens_at) && $at->lessThan($this->closes_at);
    }

    /**
     * Seguimiento de mitad de año (solo Estudio). Sin fechas cargadas, está cerrado.
     */
    public function isFollowUpOpen(?CarbonInterface $at = null): bool
    {
        if ($this->follow_up_opens_at === null || $this->follow_up_closes_at === null) {
            return false;
        }

        $at ??= now();

        return $at->greaterThanOrEqualTo($this->follow_up_opens_at) && $at->lessThan($this->follow_up_closes_at);
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    /**
     * Lo que quedó asentado en la auditoría sobre esta convocatoria (creación y cambios).
     *
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'subject');
    }

    /**
     * Lo último que quedó asentado sobre esta convocatoria: quién la creó o la modificó por última vez.
     *
     * @return MorphOne<AuditLog, $this>
     */
    public function lastAudit(): MorphOne
    {
        return $this->morphOne(AuditLog::class, 'subject')->latestOfMany();
    }
}
