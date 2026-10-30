<?php

namespace App\Models;

use Database\Factories\PaymentAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cuenta de cobro, que se carga después de la aprobación. El CBU se guarda cifrado.
 */
class PaymentAccount extends Model
{
    /** @use HasFactory<PaymentAccountFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'person_id',
        'cbu',
        'document_id',
        'created_by',
    ];

    /** El CBU no sale en arrays ni en JSON. */
    protected $hidden = [
        'cbu',
    ];

    protected function casts(): array
    {
        return [
            'cbu' => 'encrypted',
        ];
    }

    /**
     * Titular de la cuenta.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * Imagen del CBU.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
