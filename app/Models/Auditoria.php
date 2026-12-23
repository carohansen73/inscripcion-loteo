<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    public const CREATED_AT = 'fecha';

    public const UPDATED_AT = null;

    protected $table = 'auditoria';

    protected $fillable = ['actor_id', 'evento', 'sujeto_tipo', 'sujeto_id', 'datos'];

    protected function casts(): array
    {
        return ['datos' => 'array', 'fecha' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
