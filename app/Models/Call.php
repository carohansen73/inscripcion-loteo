<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CallFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function isOpen(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $at->greaterThanOrEqualTo($this->opens_at) && $at->lessThan($this->closes_at);
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }
}
